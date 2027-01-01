<?php

namespace Kanboard\Model;

use DateTimeZone;
use Kanboard\Core\Base;
use Kanboard\Core\Translator;
use Kanboard\Notification\MailDigestNotification;
use Kanboard\Notification\MailNotification;
use PDO;
use Pimple\Container;
use RuntimeException;
use Throwable;

/**
 * Notification Digest
 *
 * Stores the email notifications of users who selected the "Email (grouped per task)"
 * notification method and sends them as one email per user and task.
 *
 * A user's notifications for one task are sent together when no new one arrived for
 * NOTIFICATION_DIGEST_QUIET_PERIOD seconds, or NOTIFICATION_DIGEST_MAX_DELAY seconds
 * after the first one, whichever comes first. Mentions, closing and reopening a task,
 * and an assignee change for the new assignee are sent at once, together with
 * everything already waiting for that task.
 *
 * @package  Kanboard\Model
 */
class NotificationDigestModel extends Base
{
    /**
     * SQL table name
     *
     * @var string
     */
    const TABLE = 'user_has_pending_email_notifications';

    /**
     * A claimed batch whose sender stopped is released after this many seconds
     *
     * @var integer
     */
    const STALE_CLAIM_SECONDS = 600;

    /**
     * A batch is dropped (with an error in the log) after this many failed attempts
     *
     * @var integer
     */
    const MAX_ATTEMPTS = 3;

    /**
     * Task events that wait for the quiet period
     *
     * @var string[]
     */
    const DELAYED_EVENTS = [
        TaskModel::EVENT_CREATE,
        TaskModel::EVENT_UPDATE,
        TaskModel::EVENT_MOVE_COLUMN,
        TaskModel::EVENT_MOVE_PROJECT,
        TaskModel::EVENT_MOVE_POSITION,
        TaskModel::EVENT_MOVE_SWIMLANE,
        TaskModel::EVENT_ASSIGNEE_CHANGE, // Sent at once to the new assignee, see isImmediate()
        SubtaskModel::EVENT_CREATE,
        SubtaskModel::EVENT_UPDATE,
        SubtaskModel::EVENT_DELETE,
        CommentModel::EVENT_CREATE,
        CommentModel::EVENT_UPDATE,
        CommentModel::EVENT_DELETE,
        TaskFileModel::EVENT_CREATE,
        TaskFileModel::EVENT_DESTROY,
        TaskLinkModel::EVENT_CREATE_UPDATE,
        TaskLinkModel::EVENT_DELETE,
    ];

    /**
     * Task events sent at once, with whatever is already waiting for the same task
     *
     * @var string[]
     */
    const IMMEDIATE_EVENTS = [
        TaskModel::EVENT_USER_MENTION,
        CommentModel::EVENT_USER_MENTION,
        TaskModel::EVENT_CLOSE,
        TaskModel::EVENT_OPEN,
    ];

    /**
     * True when grouped emails are enabled (NOTIFICATION_DIGEST)
     *
     * @access private
     */
    private bool $enabled = false;

    /**
     * Seconds without a new notification before a grouped email is sent (NOTIFICATION_DIGEST_QUIET_PERIOD)
     *
     * @access private
     */
    private mixed $quietPeriod = null;

    /**
     * Maximum number of seconds a notification waits (NOTIFICATION_DIGEST_MAX_DELAY)
     *
     * @access private
     */
    private mixed $maxDelay = null;

    /**
     * Constructor
     *
     * @access public
     * @param  \Pimple\Container $container
     */
    public function __construct(Container $container)
    {
        parent::__construct($container);
        $this->configure(NOTIFICATION_DIGEST, NOTIFICATION_DIGEST_QUIET_PERIOD, NOTIFICATION_DIGEST_MAX_DELAY);
    }

    /**
     * Change the settings (the defaults come from the configuration)
     *
     * @access public
     * @param  boolean $enabled
     * @param  mixed   $quietPeriod
     * @param  mixed   $maxDelay
     * @return $this
     */
    public function configure($enabled, $quietPeriod, $maxDelay)
    {
        $this->enabled = (bool) $enabled;
        $this->quietPeriod = $quietPeriod;
        $this->maxDelay = $maxDelay;
        return $this;
    }

    /**
     * Return true if the quiet period and the maximum delay are valid
     *
     * @access public
     * @return boolean
     */
    public function hasValidSettings()
    {
        return is_int($this->quietPeriod)
            && is_int($this->maxDelay)
            && $this->quietPeriod >= 0
            && $this->maxDelay >= $this->quietPeriod;
    }

    /**
     * Return true if grouped emails are turned on in the configuration, whether the settings are valid or not
     *
     * @access public
     * @return boolean
     */
    public function isRequested()
    {
        return $this->enabled;
    }

    /**
     * Return true if the "Email (grouped per task)" method is offered and grouped emails are collected
     *
     * @access public
     * @return boolean
     */
    public function isEnabled()
    {
        return $this->enabled && $this->hasValidSettings();
    }

    /**
     * Get the maximum number of seconds a notification waits
     *
     * @access public
     * @return integer
     */
    public function getMaxDelay()
    {
        return (int) $this->maxDelay;
    }

    /**
     * Return true if a notification can be grouped
     *
     * Other notifications (overdue tasks, events of plugins, events without a task) are sent at once.
     *
     * @access public
     * @param  string $eventName
     * @return boolean
     */
    public function isCollectable($eventName, array $eventData)
    {
        return (in_array($eventName, self::DELAYED_EVENTS, true) || in_array($eventName, self::IMMEDIATE_EVENTS, true))
            && ! empty($eventData['task']['id'])
            && ! empty($eventData['task']['project_id']);
    }

    /**
     * Return true if a notification is sent at once
     *
     * Mentions, closing and reopening a task are sent at once to everybody, an assignee change
     * only to the new assignee (the event does not tell who the previous assignee was). A task
     * update that also changes the assignee is a "task.update" event with owner_id in its changes.
     *
     * @access public
     * @param  integer $userId
     * @param  string  $eventName
     * @return boolean
     */
    public function isImmediate($userId, $eventName, array $eventData)
    {
        if (in_array($eventName, self::IMMEDIATE_EVENTS, true)) {
            return true;
        }

        if ($eventName === TaskModel::EVENT_ASSIGNEE_CHANGE) {
            return isset($eventData['task']['owner_id']) && (int) $eventData['task']['owner_id'] === (int) $userId;
        }

        return $eventName === TaskModel::EVENT_UPDATE
            && isset($eventData['changes']['owner_id'])
            && (int) $eventData['changes']['owner_id'] === (int) $userId;
    }

    /**
     * Store a notification, send the task's grouped email at once when the notification is immediate
     *
     * @access public
     * @param  string $eventName
     * @throws RuntimeException when the notification cannot be stored
     */
    public function collect(array $user, $eventName, array $eventData)
    {
        // Keep 1.0 a float, as the event data that is sent at once
        $encodedData = json_encode($eventData, JSON_PRESERVE_ZERO_FRACTION);

        if ($encodedData === false) {
            throw new RuntimeException('Unable to encode the event data: '.json_last_error_msg());
        }

        $inserted = $this->db->table(self::TABLE)->insert([
            'user_id' => (int) $user['id'],
            'task_id' => (int) $eventData['task']['id'],
            'date_creation' => time(),
            'event_name' => $eventName,
            'event_data' => $encodedData,
            'author_label' => $this->userSession->isLogged() ? $this->helper->user->getFullname() : '',
            'author_name' => $this->emailClient->getAuthorName(),
            'author_email' => $this->emailClient->getAuthorEmail(),
            'attempts' => 0,
        ]);

        if ($inserted === false) {
            throw new RuntimeException('Unable to store the notification');
        }

        if ($this->isImmediate($user['id'], $eventName, $eventData)) {
            try {
                $this->sendDigest((int) $user['id'], (int) $eventData['task']['id']);
            } catch (Throwable $e) {
                // The notification is stored: it is sent with the next due emails
                $this->logger->error('NotificationDigest: unable to send the grouped email of task #'.$eventData['task']['id'].' to user #'.$user['id'].' at once: '.$e->getMessage());
            }
        }
    }

    /**
     * Send every grouped email that is due, or every waiting one with $all
     *
     * @access public
     * @param  integer $now
     * @param  boolean $all
     * @return integer Number of emails sent
     */
    public function sendDueDigests($now, $all = false)
    {
        $this->releaseStaleClaims($now);

        $statement = $this->db->execute(
            'SELECT user_id, task_id, MIN(date_creation) AS first_date, MAX(date_creation) AS last_date FROM '.
            $this->db->escapeIdentifier(self::TABLE).
            ' WHERE claim_token IS NULL GROUP BY user_id, task_id ORDER BY MIN(id)'
        );

        if ($statement === false) {
            return 0;
        }

        $sent = 0;

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $group) {
            $dueDate = $this->getDueDate([
                ['date_creation' => $group['first_date']],
                ['date_creation' => $group['last_date']],
            ]);

            if ($all) {
                $sent += $this->sendDigest((int) $group['user_id'], (int) $group['task_id']);
            } elseif ($now >= $dueDate) {
                $sent += $this->sendDigest((int) $group['user_id'], (int) $group['task_id'], $now);
            }
        }

        return $sent;
    }

    /**
     * Get the number of waiting notifications and of the emails they form
     *
     * @access public
     * @return array
     */
    public function getPendingCounts()
    {
        $statement = $this->db->execute(
            'SELECT COUNT(*) FROM (SELECT user_id FROM '.$this->db->escapeIdentifier(self::TABLE).' GROUP BY user_id, task_id) pending'
        );

        return [
            'notifications' => $this->db->table(self::TABLE)->count(),
            'emails' => $statement === false ? 0 : (int) $statement->fetchColumn(),
        ];
    }

    /**
     * Claim the waiting notifications of a user for a task, send them as one email and remove them
     *
     * Without $now the email is sent whether it is due or not. With $now, it is only sent when the
     * claimed notifications are due at that time: notifications that arrived since the caller
     * checked restart the quiet period, so the batch is released and sent later.
     *
     * @access public
     * @param  integer      $userId
     * @param  integer      $taskId
     * @param  integer|null $now
     * @return integer 1 if an email was handed to the mail client, otherwise 0
     */
    public function sendDigest($userId, $taskId, $now = null)
    {
        $token = bin2hex(random_bytes(16));

        // The update is atomic for each row: concurrent senders never claim the same notification
        $this->db->table(self::TABLE)
            ->eq('user_id', $userId)
            ->eq('task_id', $taskId)
            ->isNull('claim_token')
            ->update(['claim_token' => $token, 'claim_date' => time()]);

        $rows = $this->db->table(self::TABLE)->eq('claim_token', $token)->asc('id')->findAll();

        if (empty($rows)) {
            return 0;
        }

        if ($now !== null && $now < $this->getDueDate($rows)) {
            $this->db->table(self::TABLE)
                ->eq('claim_token', $token)
                ->update(['claim_token' => null, 'claim_date' => null]);

            return 0;
        }

        try {
            $sent = $this->deliver($userId, $rows);
        } catch (Throwable $e) {
            $this->logger->error(sprintf(
                'NotificationDigest: sending the grouped email of task #%d to user #%d failed (attempt %d of %d): %s',
                $taskId,
                $userId,
                1 + max(array_map('intval', array_column($rows, 'attempts'))),
                self::MAX_ATTEMPTS,
                $e->getMessage()
            ));

            $this->db->table(self::TABLE)
                ->eq('claim_token', $token)
                ->sumColumn('attempts', 1)
                ->update(['claim_token' => null, 'claim_date' => null]);

            $this->removeFailedNotifications();
            return 0;
        }

        $this->db->table(self::TABLE)->eq('claim_token', $token)->remove();
        return $sent;
    }

    /**
     * Get the time when notifications are due: after the quiet period, at the latest after the maximum delay
     *
     * @access private
     */
    private function getDueDate(array $rows): int
    {
        $dates = array_map('intval', array_column($rows, 'date_creation'));

        return min(max($dates) + (int) $this->quietPeriod, min($dates) + (int) $this->maxDelay);
    }

    /**
     * Release the batches of senders that stopped before finishing
     *
     * @access private
     * @param  integer $now
     */
    private function releaseStaleClaims($now): void
    {
        $stale = $this->db->table(self::TABLE)
            ->notNull('claim_token')
            ->lte('claim_date', $now - self::STALE_CLAIM_SECONDS)
            ->findAllByColumn('id');

        if (! empty($stale)) {
            $this->logger->error('NotificationDigest: releasing '.count($stale).' notification(s) whose sender stopped before finishing, they will be sent again');

            $this->db->table(self::TABLE)
                ->in('id', $stale)
                ->notNull('claim_token')
                ->lte('claim_date', $now - self::STALE_CLAIM_SECONDS)
                ->sumColumn('attempts', 1)
                ->update(['claim_token' => null, 'claim_date' => null]);

            $this->removeFailedNotifications();
        }
    }

    /**
     * Remove the notifications that could not be sent after MAX_ATTEMPTS attempts
     *
     * @access private
     */
    private function removeFailedNotifications(): void
    {
        $token = bin2hex(random_bytes(16));

        // Claim them first, so that a concurrent sender cannot take a row that is about to be removed
        $this->db->table(self::TABLE)
            ->gte('attempts', self::MAX_ATTEMPTS)
            ->isNull('claim_token')
            ->update(['claim_token' => $token, 'claim_date' => time()]);

        $failed = $this->db->table(self::TABLE)
            ->eq('claim_token', $token)
            ->columns('id', 'user_id', 'task_id', 'event_name')
            ->findAll();

        foreach ($failed as $row) {
            $this->logger->error(sprintf(
                'NotificationDigest: dropping the "%s" notification of task #%d for user #%d after %d failed attempts',
                $row['event_name'],
                $row['task_id'],
                $row['user_id'],
                self::MAX_ATTEMPTS
            ));
        }

        if (! empty($failed)) {
            $this->db->table(self::TABLE)->eq('claim_token', $token)->remove();
        }
    }

    /**
     * Build and send the email for claimed notifications
     *
     * @access private
     * @param  integer $userId
     */
    private function deliver($userId, array $rows): int
    {
        $user = $this->userModel->getById($userId);

        // The notifications may have waited: check the recipient again
        if (empty($user) || empty($user['is_active']) || empty($user['email']) || empty($user['notifications_enabled'])) {
            return 0;
        }

        $selectedTypes = $this->userNotificationTypeModel->getSelectedTypes($userId);

        if (! in_array(MailDigestNotification::TYPE, $selectedTypes, true) && ! in_array(MailNotification::TYPE, $selectedTypes, true)) {
            return 0;
        }

        // The task may have moved to another project, or been removed, since the notifications were stored
        $task = $this->taskFinderModel->getById($rows[0]['task_id']);

        if (empty($task) || ! $this->projectPermissionModel->isMember($task['project_id'], $userId)) {
            return 0;
        }

        $events = [];

        foreach ($rows as $row) {
            $eventData = json_decode($row['event_data'], true);

            if (! is_array($eventData) || empty($eventData['task']['id']) || empty($eventData['task']['project_id'])) {
                $this->logger->error('NotificationDigest: dropping the unreadable "'.$row['event_name'].'" notification #'.$row['id'].' of task #'.$row['task_id']);
                continue;
            }

            if (! $this->projectPermissionModel->isMember($eventData['task']['project_id'], $userId)) {
                continue;
            }

            if (isset($eventData['comment']) && ! $this->userNotificationModel->canSeeComment($user, $eventData['comment'])) {
                continue;
            }

            $events[] = ['row' => $row, 'data' => $eventData];
        }

        $events = $this->removeDuplicateComments($events);

        if (empty($events)) {
            return 0;
        }

        $loadedLocales = Translator::$locales;
        $previousTimezone = date_default_timezone_get();

        try {
            // Use the user language otherwise use the application language, as for other notifications
            Translator::unload();
            Translator::load(! empty($user['language']) ? $user['language'] : $this->configModel->get('application_language', 'en_US'));

            // Show dates in the timezone of the recipient
            $timezone = ! empty($user['timezone']) ? $user['timezone'] : $this->configModel->get('application_timezone', 'UTC');

            if (in_array($timezone, timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true)) {
                date_default_timezone_set($timezone);
            }

            $mailNotification = new MailNotification($this->container);

            if (count($events) === 1) {
                // A single notification is sent as the "Email" notification method would send it
                $subject = $mailNotification->getMailSubject($events[0]['row']['event_name'], $events[0]['data']);
                $html = $mailNotification->getMailContent($events[0]['row']['event_name'], $events[0]['data']);
            } else {
                $subject = $this->getDigestSubject($events);
                $html = $this->getDigestContent($mailNotification, $events);
            }

            list($authorName, $authorEmail) = $this->getDigestAuthor($events);

            $this->emailClient->send($user['email'], $user['name'] ?: $user['username'], $subject, $html, $authorName, $authorEmail);
        } finally {
            Translator::$locales = $loadedLocales;
            date_default_timezone_set($previousTimezone);
        }

        return 1;
    }

    /**
     * A new comment that mentions the user is also notified as a mention: keep only the mention
     *
     * @access private
     */
    private function removeDuplicateComments(array $events): array
    {
        $mentionedComments = [];

        foreach ($events as $event) {
            if ($event['row']['event_name'] === CommentModel::EVENT_USER_MENTION && isset($event['data']['comment']['id'])) {
                $mentionedComments[(int) $event['data']['comment']['id']] = true;
            }
        }

        if (empty($mentionedComments)) {
            return $events;
        }

        return array_values(array_filter($events, function (array $event) use ($mentionedComments): bool {
            return ! ($event['row']['event_name'] === CommentModel::EVENT_CREATE
                && isset($event['data']['comment']['id'])
                && isset($mentionedComments[(int) $event['data']['comment']['id']]));
        }));
    }

    /**
     * The author of the notifications when it is the same person for all of them, otherwise "Kanboard"
     *
     * @access private
     */
    private function getDigestAuthor(array $events): array
    {
        $first = $events[0]['row'];

        foreach ($events as $event) {
            if ($event['row']['author_name'] !== $first['author_name'] || $event['row']['author_email'] !== $first['author_email']) {
                return ['Kanboard', ''];
            }
        }

        return [$first['author_name'], $first['author_email']];
    }

    /**
     * Get the subject of a grouped email
     *
     * @access private
     */
    private function getDigestSubject(array $events): string
    {
        $eventData = $events[count($events) - 1]['data'];

        return sprintf(
            '[%s] %s',
            $eventData['project_name'] ?? $eventData['task']['project_name'],
            e('%d updates on the task #%d: %s', count($events), $eventData['task']['id'], $eventData['task']['title'])
        );
    }

    /**
     * Get the content of a grouped email
     *
     * @access private
     */
    private function getDigestContent(MailNotification $mailNotification, array $events): string
    {
        $items = [];

        foreach ($events as $event) {
            $row = $event['row'];
            $eventData = $event['data'];

            $items[] = [
                'date' => $this->helper->dt->datetime((int) $row['date_creation']),
                'title' => $row['author_label'] !== ''
                    ? $this->notificationModel->getTitleWithAuthor($row['author_label'], $row['event_name'], $eventData)
                    : $this->notificationModel->getTitleWithoutAuthor($row['event_name'], $eventData),
                'content' => $this->getEventContent($mailNotification->getMailContent($row['event_name'], $eventData), $eventData['task']),
            ];
        }

        return $this->template->render('notification/digest', [
            'task' => $events[count($events) - 1]['data']['task'],
            'items' => $items,
        ]);
    }

    /**
     * Get the part of a notification email that is specific to the event
     *
     * The HTML document, the task title and the footer are removed only when they are exactly
     * what the notification templates render, otherwise the email content is kept as it is.
     *
     * @access private
     * @param  string $html
     */
    private function getEventContent($html, array $task): string
    {
        $content = preg_replace('~^\s*<html>\s*<body>\s*~i', '', $html, 1, $opened);
        $content = preg_replace('~\s*</body>\s*</html>\s*$~i', '', $content, 1, $closed);

        if ($opened !== 1 || $closed !== 1) {
            return $html;
        }

        $title = '<h2>'.$this->helper->text->e($task['title']).' (#'.$task['id'].')</h2>';

        if (str_starts_with($content, $title)) {
            $content = ltrim(substr($content, strlen($title)));
        }

        $footer = trim($this->template->render('notification/footer', ['task' => $task]));

        if ($footer !== '' && str_ends_with($content, $footer)) {
            $content = rtrim(substr($content, 0, -strlen($footer)));
        }

        return $content;
    }
}
