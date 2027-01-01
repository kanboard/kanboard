<?php

namespace KanboardTests\units\Model;

use DateTimeZone;
use Kanboard\Core\Mail\Client;
use Kanboard\Core\Security\Role;
use Kanboard\Core\Translator;
use Kanboard\EventBuilder\CommentEventBuilder;
use Kanboard\EventBuilder\TaskEventBuilder;
use Kanboard\Model\CommentModel;
use Kanboard\Model\NotificationDigestModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFileModel;
use Kanboard\Model\TaskLinkModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\TaskModificationModel;
use Kanboard\Model\TaskProjectMoveModel;
use Kanboard\Model\UserModel;
use Kanboard\Model\UserNotificationFilterModel;
use Kanboard\Model\UserNotificationModel;
use Kanboard\Model\UserNotificationTypeModel;
use Kanboard\Notification\MailDigestNotification;
use Kanboard\Notification\MailNotification;
use Kanboard\Notification\WebNotification;
use Kanboard\Subscriber\NotificationSubscriber;
use KanboardTests\units\Base;
use KanboardTests\units\RecordingLogger;
use PicoDb\Database;
use RuntimeException;

class NotificationDigestModelTest extends Base
{
    /**
     * Mail client that records the emails instead of sending them
     */
    private ?Client $mailer = null;

    private ?RecordingLogger $log = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mailer = new class($this->container) extends Client {
            public $emails = [];
            public $failures = 0;

            public function send($recipientEmail, $recipientName, $subject, $html, $authorName = null, $authorEmail = null)
            {
                if ($this->failures > 0) {
                    $this->failures--;
                    throw new RuntimeException('Mail server unavailable');
                }

                $this->emails[] = [
                    'email' => $recipientEmail,
                    'name' => $recipientName,
                    'subject' => $subject,
                    'html' => $html,
                    'author_name' => is_null($authorName) ? $this->getAuthorName() : $authorName,
                    'author_email' => is_null($authorEmail) ? $this->getAuthorEmail() : $authorEmail,
                ];

                return $this;
            }
        };

        $this->log = new RecordingLogger();

        $this->container['emailClient'] = $this->mailer;
        $this->container['logger'] = $this->log;

        $this->container['userNotificationTypeModel']
            ->setType(MailNotification::TYPE, 'Email', MailNotification::class)
            ->setType(WebNotification::TYPE, 'Web', WebNotification::class)
            ->setType(MailDigestNotification::TYPE, 'Email (grouped per task)', MailDigestNotification::class);

        $this->container['notificationDigestModel']->configure(true, 120, 600);

        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Project <A>']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'Task <1>', 'project_id' => 1]));
        $this->assertEquals(2, $taskCreationModel->create(['title' => 'Task 2', 'project_id' => 1]));

        // Recipients: bob (grouped), carol (grouped, French, Paris), dave (email only)
        $this->assertEquals(2, $userModel->create(['username' => 'bob', 'name' => 'Bob', 'email' => 'bob@localhost']));
        $this->assertEquals(3, $userModel->create(['username' => 'carol', 'email' => 'carol@localhost', 'language' => 'fr_FR', 'timezone' => 'Europe/Paris']));
        $this->assertEquals(4, $userModel->create(['username' => 'dave', 'email' => 'dave@localhost']));
        $this->assertEquals(5, $userModel->create(['username' => 'alice', 'name' => 'Alice', 'email' => 'alice@localhost']));

        foreach ([2, 3, 4, 5] as $userId) {
            $this->assertTrue($projectUserRoleModel->addUser(1, $userId, Role::PROJECT_MEMBER));
        }

        $this->setTypes(2, [MailDigestNotification::TYPE]);
        $this->setTypes(3, [MailDigestNotification::TYPE]);
        $this->setTypes(4, [MailNotification::TYPE]);
        $this->setTypes(5, []);
    }

    protected function tearDown(): void
    {
        Translator::unload();
        parent::tearDown();
    }

    public function testSettings(): void
    {
        $model = new NotificationDigestModel($this->container);

        // Default configuration: disabled
        $this->assertFalse(NOTIFICATION_DIGEST);
        $this->assertFalse($model->isEnabled());
        $this->assertTrue($model->hasValidSettings());
        $this->assertSame(600, $model->getMaxDelay());

        $this->assertTrue($model->configure(true, 120, 600)->isEnabled());
        $this->assertTrue($model->configure(true, 0, 0)->isEnabled());
        $this->assertTrue($model->configure(true, 60, 60)->isEnabled());
        $this->assertFalse($model->configure(false, 120, 600)->isEnabled());
        $this->assertFalse($model->isRequested());
        $this->assertTrue($model->configure(true, 600, 120)->isRequested());

        $this->assertFalse($model->configure(true, -1, 600)->hasValidSettings());
        $this->assertFalse($model->configure(true, 600, 120)->hasValidSettings());
        $this->assertFalse($model->configure(true, '120', 600)->hasValidSettings());
        $this->assertFalse($model->configure(true, 120, null)->hasValidSettings());
        $this->assertFalse($model->configure(true, 'abc', 600)->hasValidSettings());
        $this->assertFalse($model->configure(true, '-0.5', 600)->hasValidSettings());
        $this->assertFalse($model->configure(true, 600, 120)->isEnabled());
    }

    public function testIsCollectable(): void
    {
        $model = $this->container['notificationDigestModel'];
        $eventData = ['task' => ['id' => 1, 'project_id' => 1]];

        foreach (array_merge(NotificationDigestModel::DELAYED_EVENTS, NotificationDigestModel::IMMEDIATE_EVENTS) as $eventName) {
            $this->assertTrue($model->isCollectable($eventName, $eventData), $eventName);
        }

        $this->assertFalse($model->isCollectable(TaskModel::EVENT_OVERDUE, $eventData));
        $this->assertFalse($model->isCollectable('plugin.event', $eventData));
        $this->assertFalse($model->isCollectable(TaskModel::EVENT_CREATE, []));
        $this->assertFalse($model->isCollectable(TaskModel::EVENT_CREATE, ['task' => ['id' => 1]]));
    }

    public function testEveryNotificationEventIsHandled(): void
    {
        // Every event sent by the notification subscriber is either grouped or sent at once on purpose
        $handled = array_merge(NotificationDigestModel::DELAYED_EVENTS, NotificationDigestModel::IMMEDIATE_EVENTS);
        $subscribed = array_keys(NotificationSubscriber::getSubscribedEvents());

        sort($handled);
        sort($subscribed);

        $this->assertSame($subscribed, $handled);
    }

    public function testIsImmediate(): void
    {
        $model = $this->container['notificationDigestModel'];
        $eventData = ['task' => ['id' => 1, 'project_id' => 1, 'owner_id' => 2]];

        $this->assertTrue($model->isImmediate(3, CommentModel::EVENT_USER_MENTION, $eventData));
        $this->assertTrue($model->isImmediate(3, TaskModel::EVENT_USER_MENTION, $eventData));
        $this->assertTrue($model->isImmediate(3, TaskModel::EVENT_CLOSE, $eventData));
        $this->assertTrue($model->isImmediate(3, TaskModel::EVENT_OPEN, $eventData));
        $this->assertTrue($model->isImmediate(2, TaskModel::EVENT_ASSIGNEE_CHANGE, $eventData));
        $this->assertTrue($model->isImmediate('2', TaskModel::EVENT_ASSIGNEE_CHANGE, $eventData));
        $this->assertFalse($model->isImmediate(3, TaskModel::EVENT_ASSIGNEE_CHANGE, $eventData));
        $this->assertFalse($model->isImmediate(2, TaskModel::EVENT_UPDATE, $eventData));
        $this->assertTrue($model->isImmediate(2, TaskModel::EVENT_UPDATE, $eventData + ['changes' => ['owner_id' => 2, 'title' => 'New title']]));
        $this->assertFalse($model->isImmediate(3, TaskModel::EVENT_UPDATE, $eventData + ['changes' => ['owner_id' => 2, 'title' => 'New title']]));
        $this->assertFalse($model->isImmediate(2, TaskModel::EVENT_UPDATE, $eventData + ['changes' => ['title' => 'New title']]));
        $this->assertFalse($model->isImmediate(2, CommentModel::EVENT_CREATE, $eventData));
    }

    public function testBurstIsSentAsOneEmailPerRecipient(): void
    {
        $model = $this->container['notificationDigestModel'];

        $this->notify(TaskModel::EVENT_CREATE, $this->taskEvent(1));
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->notify(CommentModel::EVENT_CREATE, $this->commentEvent($this->createComment(1, 'Hello <world>')));
        $this->notify(TaskModel::EVENT_CREATE, $this->taskEvent(2));

        // Dave (Email) got every notification at once, Bob and Carol nothing yet
        $this->assertSame(['dave@localhost'], array_unique($this->recipients()));
        $this->assertCount(4, $this->mailer->emails);
        $this->mailer->emails = [];

        $this->assertSame(['notifications' => 8, 'emails' => 4], $model->getPendingCounts());

        $now = time();
        $this->assertSame(0, $model->sendDueDigests($now));
        $this->assertEmpty($this->mailer->emails);

        $this->assertSame(4, $model->sendDueDigests($now + 120));
        $this->assertSame(['notifications' => 0, 'emails' => 0], $model->getPendingCounts());
        $this->assertSame(0, $model->sendDueDigests($now + 120));

        $emails = $this->emailsByRecipientAndSubject();
        $this->assertSame(['bob@localhost', 'carol@localhost'], array_keys($emails));
        $this->assertCount(2, $emails['bob@localhost']);
        $this->assertCount(2, $emails['carol@localhost']);

        // Several notifications: one grouped email
        $bob = $emails['bob@localhost']['[Project <A>] 3 updates on the task #1: Task <1>'];
        $this->assertSame('Bob', $bob['name']);
        $this->assertSame('Kanboard', $bob['author_name']);
        $this->assertSame('', $bob['author_email']);
        $this->assertStringStartsWith("<html>\n<body>\n<h2>Task &lt;1&gt; (#1)</h2>", $bob['html']);
        $this->assertStringContainsString('3 updates on this task:', $bob['html']);
        $this->assertStringContainsString('New task #1: Task &lt;1&gt;', $bob['html']);
        $this->assertStringContainsString('Task updated #1', $bob['html']);
        $this->assertStringContainsString('New comment on task #1', $bob['html']);
        $this->assertStringContainsString('Hello &lt;world&gt;', $bob['html']);
        $this->assertSame(1, substr_count($bob['html'], '<html>'));
        $this->assertSame(1, substr_count($bob['html'], '</html>'));
        $this->assertSame(1, substr_count($bob['html'], '<h2>'));
        $this->assertSame(1, substr_count($bob['html'], "<hr/>\nKanboard"));
        $this->assertSame(3, substr_count($bob['html'], ' &mdash; '));

        // A single notification is sent exactly as the "Email" notification method sends it
        $mailNotification = new MailNotification($this->container);
        $single = $emails['bob@localhost']['[Project <A>] New task #2: Task 2'];
        $eventData = $this->taskEvent(2);
        $this->assertSame($mailNotification->getMailSubject(TaskModel::EVENT_CREATE, $eventData), '[Project <A>] New task #2: Task 2');
        $this->assertSame($mailNotification->getMailContent(TaskModel::EVENT_CREATE, $eventData), $single['html']);

        // Carol gets her email in French
        $this->assertArrayHasKey('[Project <A>] 3 mises à jour de la tâche n°1 : Task <1>', $emails['carol@localhost']);
        $this->assertArrayHasKey('[Project <A>] Nouvelle tâche n°2 : Task 2', $emails['carol@localhost']);
        $this->assertEmpty($this->log->errors);
    }

    public function testMaximumDelay(): void
    {
        $model = $this->container['notificationDigestModel'];
        $model->configure(true, 120, 300);

        $this->notify(TaskModel::EVENT_CREATE, $this->taskEvent(1));
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));

        // The first notification of each recipient is 290 seconds old, the last one is new
        $this->db()->table(NotificationDigestModel::TABLE)->eq('event_name', TaskModel::EVENT_CREATE)->update(['date_creation' => time() - 290]);

        $now = time();
        $this->assertSame(0, $model->sendDueDigests($now));
        $this->assertSame(2, $model->sendDueDigests($now + 10));
    }

    public function testSendAll(): void
    {
        $model = $this->container['notificationDigestModel'];

        $this->notify(TaskModel::EVENT_CREATE, $this->taskEvent(1));
        $this->mailer->emails = [];

        $this->assertSame(0, $model->sendDueDigests(time()));
        $this->assertSame(2, $model->sendDueDigests(time(), true));
        $this->assertCount(2, $this->mailer->emails);
        $this->assertSame(['notifications' => 0, 'emails' => 0], $model->getPendingCounts());
    }

    public function testMentionIsSentAtOnceWithWaitingNotifications(): void
    {
        $model = $this->container['notificationDigestModel'];
        $userNotificationModel = new UserNotificationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));

        // A new comment mentions Bob: Bob gets the comment and the mention (once) with the waiting update
        $commentId = $this->createComment(1, 'Hi @bob');
        $commentEvent = $this->commentEvent($commentId);
        $this->notify(CommentModel::EVENT_CREATE, $commentEvent);
        $userNotificationModel->sendUserNotification($userModel->getById(2), CommentModel::EVENT_USER_MENTION, $commentEvent + ['mention' => $userModel->getById(2)]);

        $emails = $this->emailsByRecipientAndSubject();
        $this->assertSame(['dave@localhost', 'bob@localhost'], array_keys($emails));

        $bob = $emails['bob@localhost']['[Project <A>] 2 updates on the task #1: Task <1>'];
        $this->assertStringContainsString('Task updated #1', $bob['html']);
        $this->assertStringContainsString('You were mentioned in a comment on the task #1', $bob['html']);
        $this->assertStringNotContainsString('New comment on task #1', $bob['html']);
        $this->assertSame(1, substr_count($bob['html'], 'Hi @bob'));

        // Carol's notifications still wait
        $this->assertSame(['notifications' => 2, 'emails' => 1], $model->getPendingCounts());
    }

    public function testCloseIsSentAtOnce(): void
    {
        $this->notify(TaskModel::EVENT_CLOSE, $this->taskEvent(1));

        $this->assertSame(['bob@localhost', 'carol@localhost', 'dave@localhost'], $this->recipients());
        $this->assertSame(['notifications' => 0, 'emails' => 0], $this->container['notificationDigestModel']->getPendingCounts());
    }

    public function testAssigneeChangeIsSentAtOnceToTheNewAssigneeOnly(): void
    {
        $taskModificationModel = new TaskModificationModel($this->container);
        $this->assertTrue($taskModificationModel->update(['id' => 1, 'owner_id' => 2]));

        $this->notify(TaskModel::EVENT_ASSIGNEE_CHANGE, $this->taskEvent(1));

        $this->assertSame(['bob@localhost', 'dave@localhost'], $this->recipients());
        $this->assertSame(['notifications' => 1, 'emails' => 1], $this->container['notificationDigestModel']->getPendingCounts());
    }

    public function testAssigneeChangedWithOtherFieldsIsSentAtOnceToTheNewAssignee(): void
    {
        // Through the real event flow: changing the assignee and the title fires "task.update", not "task.assignee_change"
        $this->container['dispatcher']->addSubscriber(new NotificationSubscriber($this->container));
        $taskModificationModel = new TaskModificationModel($this->container);
        $this->assertTrue($taskModificationModel->update(['id' => 1, 'owner_id' => 2, 'title' => 'New title']));

        $this->assertSame(['bob@localhost', 'dave@localhost'], $this->recipients());
        $this->assertSame(['notifications' => 1, 'emails' => 1], $this->container['notificationDigestModel']->getPendingCounts());
    }

    public function testRecipientMustHaveAccessToTheCurrentProjectOfTheTask(): void
    {
        $model = $this->container['notificationDigestModel'];
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskProjectMoveModel = new TaskProjectMoveModel($this->container);

        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));

        // The task moves to project B, where Bob is a member and Carol is not
        $this->assertTrue($projectUserRoleModel->addUser(2, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($taskProjectMoveModel->moveToProject(1, 2));
        $this->mailer->emails = [];

        $this->assertSame(1, $model->sendDueDigests(time(), true));
        $this->assertSame(['bob@localhost'], $this->recipients());
        $this->assertSame(0, $model->getPendingCounts()['notifications']);
    }

    public function testNotificationArrivedAfterTheDueCheckRestartsTheQuietPeriod(): void
    {
        $model = $this->container['notificationDigestModel'];
        $now = time();

        $this->setTypes(3, []);
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->db()->table(NotificationDigestModel::TABLE)->update(['date_creation' => $now - 200]);

        // A new notification arrives between the due check and the claim
        $this->notify(TaskModel::EVENT_CREATE, $this->taskEvent(1));
        $this->mailer->emails = [];

        $this->assertSame(0, $model->sendDigest(2, 1, $now));
        $this->assertEmpty($this->mailer->emails);
        $this->assertSame(['notifications' => 2, 'emails' => 1], $model->getPendingCounts());
        $this->assertSame(0, $this->db()->table(NotificationDigestModel::TABLE)->notNull('claim_token')->count());

        $this->assertSame(1, $model->sendDigest(2, 1, $now + 120));
        $this->assertSame(['bob@localhost'], $this->recipients());
        $this->assertSame(0, $model->getPendingCounts()['notifications']);
    }

    public function testFailedNotificationClaimedByAnotherSenderIsKept(): void
    {
        $model = $this->container['notificationDigestModel'];

        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->db()->table(NotificationDigestModel::TABLE)->update(['attempts' => 2]);

        // Carol's notification failed too, but another sender is retrying it
        $this->db()->table(NotificationDigestModel::TABLE)->eq('user_id', 3)->update(['attempts' => 3, 'claim_token' => 'other-sender', 'claim_date' => time()]);
        $this->mailer->emails = [];
        $this->mailer->failures = 1;

        $this->assertSame(0, $model->sendDigest(2, 1));
        $this->assertSame([3], array_map('intval', $this->db()->table(NotificationDigestModel::TABLE)->findAllByColumn('user_id')));
        $this->assertSame('other-sender', $this->db()->table(NotificationDigestModel::TABLE)->findOneColumn('claim_token'));
        $this->assertStringContainsString('dropping the "task.update" notification of task #1 for user #2 after 3 failed attempts', end($this->log->errors));
        $this->assertStringNotContainsString('user #3', implode("\n", $this->log->errors));
    }

    public function testAuthorOfTheNotifications(): void
    {
        $model = $this->container['notificationDigestModel'];
        $userModel = new UserModel($this->container);

        // Every notification by Alice: sent "via Kanboard" in her name with her address as reply-to
        $_SESSION['user'] = $userModel->getById(5);
        $this->notify(TaskModel::EVENT_CREATE, $this->taskEvent(1));
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(2, ['title' => 'Old title']));
        $this->mailer->emails = [];

        $this->assertSame(4, $model->sendDueDigests(time(), true));
        $emails = $this->emailsByRecipientAndSubject();

        $bob = $emails['bob@localhost']['[Project <A>] 2 updates on the task #1: Task <1>'];
        $this->assertSame('Alice via Kanboard', $bob['author_name']);
        $this->assertSame('alice@localhost', $bob['author_email']);
        $this->assertStringContainsString('Alice created the task #1', $bob['html']);
        $this->assertStringContainsString('Alice updated the task #1', $bob['html']);

        // Notifications by several people: sent by Kanboard
        $this->mailer->emails = [];
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $_SESSION['user'] = $userModel->getById(4);
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->mailer->emails = [];

        $this->assertSame(2, $model->sendDueDigests(time(), true));
        $emails = $this->emailsByRecipientAndSubject();
        $bob = $emails['bob@localhost']['[Project <A>] 2 updates on the task #1: Task <1>'];
        $this->assertSame('Kanboard', $bob['author_name']);
        $this->assertSame('', $bob['author_email']);
        $this->assertStringContainsString('Alice updated the task #1', $bob['html']);
        $this->assertStringContainsString('dave updated the task #1', $bob['html']);
    }

    public function testRecipientIsCheckedAgainWhenSending(): void
    {
        $model = $this->container['notificationDigestModel'];
        $userModel = new UserModel($this->container);
        $userNotificationModel = new UserNotificationModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);

        $cases = [
            'disabled user' => function () use ($userModel): bool {
                return $userModel->disable(2);
            },
            'notifications turned off' => function () use ($userNotificationModel): bool {
                return $userNotificationModel->disableNotification(2);
            },
            'no email method left' => function (): bool {
                $this->setTypes(2, [WebNotification::TYPE]);
                return true;
            },
            'no email address' => function () use ($userModel): bool {
                return $userModel->update(['id' => 2, 'email' => '']);
            },
            'removed from the project' => function () use ($projectUserRoleModel): bool {
                return $projectUserRoleModel->removeUser(1, 2);
            },
        ];

        foreach ($cases as $case => $change) {
            $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
            $this->assertTrue($change(), $case);

            $this->mailer->emails = [];
            $this->assertSame(1, $model->sendDueDigests(time(), true), $case);
            $this->assertSame(['carol@localhost'], $this->recipients(), $case);
            $this->assertSame(0, $model->getPendingCounts()['notifications'], $case);

            // Back to the initial state
            $this->assertTrue($userModel->enable(2));
            $this->assertTrue($userModel->update(['id' => 2, 'email' => 'bob@localhost']));
            $this->assertTrue($userNotificationModel->enableNotification(2));
            $this->setTypes(2, [MailDigestNotification::TYPE]);
            $projectUserRoleModel->removeUser(1, 2);
            $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        }
    }

    public function testSwitchingBackToEmailStillSendsWaitingNotifications(): void
    {
        $model = $this->container['notificationDigestModel'];

        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->setTypes(2, [MailNotification::TYPE]);
        $this->mailer->emails = [];

        $this->assertSame(2, $model->sendDueDigests(time(), true));
        $this->assertSame(['bob@localhost', 'carol@localhost'], $this->recipients());
    }

    public function testRestrictedCommentIsCheckedAgainWhenSending(): void
    {
        $model = $this->container['notificationDigestModel'];
        $userModel = new UserModel($this->container);

        $this->assertTrue($userModel->update(['id' => 2, 'role' => Role::APP_MANAGER]));
        $commentModel = new CommentModel($this->container);
        $commentId = $commentModel->create(['task_id' => 1, 'user_id' => 1, 'comment' => 'Managers only', 'visibility' => Role::APP_MANAGER]);
        $this->assertNotFalse($commentId);

        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->notify(CommentModel::EVENT_CREATE, $this->commentEvent($commentId));

        // Bob is no longer a manager when the email is sent
        $this->assertTrue($userModel->update(['id' => 2, 'role' => Role::APP_USER]));
        $this->mailer->emails = [];

        $this->assertSame(2, $model->sendDueDigests(time(), true));
        $emails = $this->emailsByRecipientAndSubject();
        $this->assertArrayHasKey('[Project <A>] Task updated #1', $emails['bob@localhost']);
        $this->assertStringNotContainsString('Managers only', implode('', array_column($this->mailer->emails, 'html')));
    }

    public function testTimezoneAndLanguageOfTheRecipient(): void
    {
        $model = $this->container['notificationDigestModel'];

        $this->notify(TaskModel::EVENT_CREATE, $this->taskEvent(1));
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->db()->table(NotificationDigestModel::TABLE)->update(['date_creation' => 1767225600]); // 2026-01-01 00:00 UTC
        $this->mailer->emails = [];

        Translator::load('en_US');
        $this->assertSame(2, $model->sendDueDigests(time(), true));
        $emails = $this->emailsByRecipientAndSubject();

        $this->assertStringContainsString('01/01/2026 00:00', $emails['bob@localhost']['[Project <A>] 2 updates on the task #1: Task <1>']['html']);
        $carol = $emails['carol@localhost']['[Project <A>] 2 mises à jour de la tâche n°1 : Task <1>']['html'];
        $this->assertStringContainsString('01/01/2026 01:00', $carol);
        $this->assertStringContainsString('2 mises à jour de cette tâche :', $carol);

        // The sender's timezone and language are restored
        $this->assertSame('UTC', date_default_timezone_get());
        $this->assertSame('2 updates on the task #1: x', e('%d updates on the task #%d: %s', 2, 1, 'x'));
    }

    public function testTimezoneAliasOfTheRecipient(): void
    {
        // "Asia/Calcutta" is an alias that timezone_identifiers_list() does not list by default.
        // Systems without the old aliases (Debian 13 without tzdata-legacy) do not know it at all.
        $aliasIsKnown = in_array('Asia/Calcutta', timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true);

        $this->assertDigestDateForTimezone('Asia/Calcutta', $aliasIsKnown ? '01/01/2026 05:30' : '01/01/2026 00:00');
    }

    public function testUnknownTimezoneOfTheRecipientUsesTheApplicationTimezone(): void
    {
        $this->assertDigestDateForTimezone('Unknown/Timezone', '01/01/2026 00:00');
    }

    public function testSettingsFormWhenGroupedEmailIsOffered(): void
    {
        $userNotificationModel = new UserNotificationModel($this->container);

        $this->setTypes(2, [MailDigestNotification::TYPE, WebNotification::TYPE]);
        $settings = $userNotificationModel->readSettings(2);

        $this->assertSame([MailDigestNotification::TYPE, WebNotification::TYPE], $settings['notification_types']);
    }

    public function testSettingsFormShowsEmailWhenGroupedEmailIsNotOffered(): void
    {
        // Turned off: the type is registered but hidden
        $this->container['userNotificationTypeModel'] = new UserNotificationTypeModel($this->container);
        $this->container['userNotificationTypeModel']
            ->setType(MailNotification::TYPE, 'Email', MailNotification::class)
            ->setType(MailDigestNotification::TYPE, 'Email (grouped per task)', MailDigestNotification::class, true)
            ->setType(WebNotification::TYPE, 'Web', WebNotification::class);

        $userNotificationModel = new UserNotificationModel($this->container);

        $this->setTypes(2, [MailDigestNotification::TYPE, WebNotification::TYPE]);
        $this->assertSame([WebNotification::TYPE, MailNotification::TYPE], $userNotificationModel->readSettings(2)['notification_types']);

        $this->setTypes(2, [MailDigestNotification::TYPE, MailNotification::TYPE]);
        $this->assertSame([MailNotification::TYPE], $userNotificationModel->readSettings(2)['notification_types']);

        $this->setTypes(2, [WebNotification::TYPE]);
        $this->assertSame([WebNotification::TYPE], $userNotificationModel->readSettings(2)['notification_types']);

        // The stored selection is unchanged until the user saves the form
        $this->setTypes(2, [MailDigestNotification::TYPE]);
        $this->assertSame([MailNotification::TYPE], $userNotificationModel->readSettings(2)['notification_types']);
        $this->assertSame([MailDigestNotification::TYPE], array_values($this->container['userNotificationTypeModel']->getSelectedTypes(2)));
    }

    public function testDeletedTaskRemovesWaitingNotifications(): void
    {
        $model = $this->container['notificationDigestModel'];
        $taskModel = new TaskModel($this->container);

        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(2, ['title' => 'Old title']));
        $this->assertSame(4, $model->getPendingCounts()['notifications']);

        $this->assertTrue($taskModel->remove(1));
        $this->assertSame(['notifications' => 2, 'emails' => 2], $model->getPendingCounts());
    }

    public function testFailedEmailIsRetriedThenDropped(): void
    {
        $model = $this->container['notificationDigestModel'];

        $this->setTypes(3, []);
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->mailer->emails = [];
        $this->mailer->failures = 1;

        // First attempt fails, the notification waits for the next run
        $this->assertSame(0, $model->sendDueDigests(time(), true));
        $this->assertSame(['notifications' => 1, 'emails' => 1], $model->getPendingCounts());
        $this->assertSame(1, (int) $this->db()->table(NotificationDigestModel::TABLE)->findOneColumn('attempts'));
        $this->assertNull($this->db()->table(NotificationDigestModel::TABLE)->findOneColumn('claim_token'));
        $this->assertCount(1, $this->log->errors);
        $this->assertStringContainsString('(attempt 1 of 3): Mail server unavailable', $this->log->errors[0]);

        // Second attempt succeeds
        $this->assertSame(1, $model->sendDueDigests(time(), true));
        $this->assertCount(1, $this->mailer->emails);
        $this->assertSame(0, $model->getPendingCounts()['notifications']);

        // Three failures: dropped
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->mailer->failures = 3;

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->assertSame(0, $model->sendDueDigests(time(), true));
        }

        $this->assertSame(0, $model->getPendingCounts()['notifications']);
        $this->assertStringContainsString('dropping the "task.update" notification of task #1 for user #2 after 3 failed attempts', end($this->log->errors));
    }

    public function testStaleClaimIsReleased(): void
    {
        $model = $this->container['notificationDigestModel'];

        $this->setTypes(3, []);
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->mailer->emails = [];

        // A sender claimed the notification and stopped
        $this->db()->table(NotificationDigestModel::TABLE)->update(['claim_token' => 'abc', 'claim_date' => time() - 300]);
        $this->assertSame(0, $model->sendDueDigests(time(), true));

        $this->db()->table(NotificationDigestModel::TABLE)->update(['claim_date' => time() - 600]);
        $this->assertSame(1, $model->sendDueDigests(time(), true));
        $this->assertSame(['bob@localhost'], $this->recipients());
        $this->assertStringContainsString('releasing 1 notification(s)', $this->log->errors[0]);
    }

    public function testClaimedNotificationsAreNotSentTwice(): void
    {
        $model = $this->container['notificationDigestModel'];

        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->db()->table(NotificationDigestModel::TABLE)->eq('user_id', 2)->update(['claim_token' => 'other-sender', 'claim_date' => time()]);
        $this->mailer->emails = [];

        $this->assertSame(0, $model->sendDigest(2, 1));
        $this->assertSame(1, $model->sendDigest(3, 1));
        $this->assertSame(0, $model->sendDigest(3, 1));
        $this->assertSame(['carol@localhost'], $this->recipients());
    }

    public function testUnreadableNotificationIsDropped(): void
    {
        $model = $this->container['notificationDigestModel'];

        $this->setTypes(3, []);
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->notify(TaskModel::EVENT_CREATE, $this->taskEvent(1));
        $first = $this->db()->table(NotificationDigestModel::TABLE)->asc('id')->findOneColumn('id');
        $this->db()->table(NotificationDigestModel::TABLE)->eq('id', $first)->update(['event_data' => '{broken']);
        $this->mailer->emails = [];

        $this->assertSame(1, $model->sendDueDigests(time(), true));
        $this->assertSame('[Project <A>] New task #1: Task <1>', $this->mailer->emails[0]['subject']);
        $this->assertStringContainsString('dropping the unreadable "task.update" notification', $this->log->errors[0]);
    }

    public function testDisabledSendsAtOnce(): void
    {
        $model = $this->container['notificationDigestModel'];
        $model->configure(false, 120, 600);

        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));

        $this->assertSame(['bob@localhost', 'carol@localhost', 'dave@localhost'], $this->recipients());
        $this->assertSame(0, $model->getPendingCounts()['notifications']);
    }

    public function testInvalidSettingsSendAtOnce(): void
    {
        $model = $this->container['notificationDigestModel'];
        $model->configure(true, 600, 120);

        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));

        $this->assertCount(3, $this->mailer->emails);
        $this->assertSame(0, $model->getPendingCounts()['notifications']);
    }

    public function testOtherNotificationsAreSentAtOnce(): void
    {
        $userNotificationModel = new UserNotificationModel($this->container);
        $userModel = new UserModel($this->container);

        $userNotificationModel->sendUserNotification($userModel->getById(2), TaskModel::EVENT_OVERDUE, [
            'tasks' => [['id' => 1, 'title' => 'Task <1>', 'date_due' => time(), 'project_id' => 1, 'project_name' => 'Project <A>', 'assignee_name' => '', 'assignee_username' => '']],
            'project_name' => 'Project <A>',
        ]);

        $this->assertSame(['bob@localhost'], $this->recipients());
        $this->assertSame(0, $this->container['notificationDigestModel']->getPendingCounts()['notifications']);
    }

    public function testNotificationThatCannotBeStoredIsSentAtOnce(): void
    {
        $userNotificationModel = new UserNotificationModel($this->container);
        $userModel = new UserModel($this->container);

        $eventData = $this->taskEvent(1, ['title' => 'Old title']);
        $eventData['task']['description'] = "Invalid UTF-8: \xB1\x31";

        $userNotificationModel->sendUserNotification($userModel->getById(2), TaskModel::EVENT_UPDATE, $eventData);

        $this->assertSame(['bob@localhost'], $this->recipients());
        $this->assertSame(0, $this->container['notificationDigestModel']->getPendingCounts()['notifications']);
        $this->assertStringContainsString('unable to store the "task.update" notification for user #2, sending it at once', $this->log->errors[0]);
    }

    public function testUserWithoutEmailAddressGetsNothing(): void
    {
        $userModel = new UserModel($this->container);
        $this->assertTrue($userModel->update(['id' => 2, 'email' => '']));

        $this->notify(TaskModel::EVENT_CLOSE, $this->taskEvent(1));

        $this->assertSame(['carol@localhost', 'dave@localhost'], $this->recipients());
        $this->assertSame(0, $this->container['notificationDigestModel']->getPendingCounts()['notifications']);
    }

    public function testEmailAndGroupedEmailSelectedSendsOnlyTheGroupedEmail(): void
    {
        $model = $this->container['notificationDigestModel'];
        $this->setTypes(2, [MailNotification::TYPE, MailDigestNotification::TYPE]);

        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));

        $this->assertSame(['dave@localhost', 'dave@localhost'], $this->recipients());
        $this->mailer->emails = [];

        $this->assertSame(2, $model->sendDueDigests(time(), true));
        $this->assertSame(['bob@localhost', 'carol@localhost'], $this->recipients());

        // Turned off: one email per notification, not two
        $model->configure(false, 120, 600);
        $this->mailer->emails = [];
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->assertSame(['bob@localhost', 'carol@localhost', 'dave@localhost'], $this->recipients());
    }

    public function testEveryEventRendersInAGroupedEmail(): void
    {
        $model = $this->container['notificationDigestModel'];
        $subtaskModel = new SubtaskModel($this->container);
        $fileModel = new TaskFileModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $commentModel = new CommentModel($this->container);

        $this->setTypes(3, []);
        $this->assertEquals(1, $subtaskModel->create(['title' => 'Subtask <x>', 'task_id' => 1]));
        $this->assertEquals(1, $fileModel->create(1, 'file.txt', 'path', 12));
        $this->assertEquals(1, $taskLinkModel->create(1, 2, 1));
        $commentId = $this->createComment(1, 'Comment <y>');

        $eventData = $this->taskEvent(1) + [
            'subtask' => $subtaskModel->getByIdWithDetails(1),
            'file' => $fileModel->getById(1),
            'task_link' => $taskLinkModel->getById(1),
            'comment' => $commentModel->getById($commentId),
            'changes' => ['title' => 'Changed'],
        ];

        $events = array_diff(
            array_merge(NotificationDigestModel::DELAYED_EVENTS, NotificationDigestModel::IMMEDIATE_EVENTS),
            NotificationDigestModel::IMMEDIATE_EVENTS
        );

        $userModel = new UserModel($this->container);
        $userNotificationModel = new UserNotificationModel($this->container);

        foreach ($events as $eventName) {
            $userNotificationModel->sendUserNotification($userModel->getById(2), $eventName, $eventData);
        }

        $this->assertEmpty($this->mailer->emails);
        $this->assertSame(1, $model->sendDueDigests(time(), true));

        $html = $this->mailer->emails[0]['html'];
        $this->assertSame('[Project <A>] '.count($events).' updates on the task #1: Task <1>', $this->mailer->emails[0]['subject']);
        $this->assertSame(1, substr_count($html, '<html>'));
        $this->assertSame(1, substr_count($html, '<body>'));
        $this->assertSame(1, substr_count($html, '<h2>'));
        $this->assertSame(count($events), substr_count($html, ' &mdash; '));
        $this->assertStringNotContainsString('<h3>Notification', $html);
        $this->assertStringNotContainsString(' &mdash; Notification</h3>', $html);
        $this->assertEmpty($this->log->errors);
    }

    private function assertDigestDateForTimezone(string $timezone, string $expectedDate): void
    {
        $model = $this->container['notificationDigestModel'];

        // Stored as is, as a value saved before the timezone database changed
        $this->db()->table(UserModel::TABLE)->eq('id', 2)->update(['timezone' => $timezone]);
        $this->setTypes(3, []);

        $this->notify(TaskModel::EVENT_CREATE, $this->taskEvent(1));
        $this->notify(TaskModel::EVENT_UPDATE, $this->taskEvent(1, ['title' => 'Old title']));
        $this->db()->table(NotificationDigestModel::TABLE)->update(['date_creation' => 1767225600]); // 2026-01-01 00:00 UTC
        $this->mailer->emails = [];

        $this->assertSame(1, $model->sendDueDigests(time(), true));
        $this->assertStringContainsString($expectedDate, $this->mailer->emails[0]['html']);
        $this->assertEmpty($this->log->errors);
        $this->assertSame('UTC', date_default_timezone_get());
    }

    private function db(): Database
    {
        return $this->container['db'];
    }

    private function setTypes(int $userId, array $types): void
    {
        $userNotificationModel = new UserNotificationModel($this->container);
        $userNotificationModel->saveSettings($userId, [
            'notifications_filter' => UserNotificationFilterModel::FILTER_NONE,
            'notification_types' => array_fill_keys($types, 1),
        ]);
    }

    private function notify(string $eventName, array $eventData): void
    {
        $userNotificationModel = new UserNotificationModel($this->container);
        $userNotificationModel->sendNotifications($eventName, $eventData);
    }

    private function taskEvent(int $taskId, array $changes = []): array
    {
        $builder = TaskEventBuilder::getInstance($this->container)->withTaskId($taskId);

        if (! empty($changes)) {
            $builder->withChanges($changes);
        }

        return $builder->buildEvent()->getAll();
    }

    private function createComment(int $taskId, string $text): int
    {
        $commentModel = new CommentModel($this->container);
        $commentId = $commentModel->create(['task_id' => $taskId, 'user_id' => 1, 'comment' => $text]);
        $this->assertNotFalse($commentId);
        return $commentId;
    }

    private function commentEvent(int $commentId): array
    {
        return CommentEventBuilder::getInstance($this->container)->withCommentId($commentId)->buildEvent()->getAll();
    }

    private function recipients(): array
    {
        $recipients = array_column($this->mailer->emails, 'email');
        sort($recipients);
        return $recipients;
    }

    private function emailsByRecipientAndSubject(): array
    {
        $emails = [];

        foreach ($this->mailer->emails as $email) {
            $emails[$email['email']][$email['subject']] = $email;
        }

        return $emails;
    }
}
