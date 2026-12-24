<?php

declare(strict_types=1);

namespace KanboardTests\units\Job;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Event\TaskEvent;
use Kanboard\Job\UserMentionJob;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\UserModel;
use Kanboard\Event\GenericEvent;

class UserMentionJobTest extends Base
{
    public function testGetMentionedUsersWithNoMentions(): void
    {
        $userModel = new UserModel($this->container);
        $userMentionJob = new UserMentionJob($this->container);

        $this->assertNotFalse($userModel->create(['username' => 'user1']));
        $this->assertEmpty($userMentionJob->getMentionedUsers('test'));
    }

    public function testGetMentionedUsersWithNotficationDisabled(): void
    {
        $userModel = new UserModel($this->container);
        $userMentionJob = new UserMentionJob($this->container);

        $this->assertNotFalse($userModel->create(['username' => 'user1']));
        $this->assertEmpty($userMentionJob->getMentionedUsers('test @user1'));
    }

    public function testGetMentionedUsersWithNotficationEnabled(): void
    {
        $userModel = new UserModel($this->container);
        $userMentionJob = new UserMentionJob($this->container);

        $this->assertNotFalse($userModel->create(['username' => 'user1']));
        $this->assertNotFalse($userModel->create(['username' => 'user2', 'name' => 'Foobar', 'notifications_enabled' => 1]));

        $users = $userMentionJob->getMentionedUsers('test @user2');
        $this->assertCount(1, $users);
        $this->assertEquals('user2', $users[0]['username']);
        $this->assertEquals('Foobar', $users[0]['name']);
        $this->assertEquals('', $users[0]['email']);
        $this->assertEquals('', $users[0]['language']);
    }

    public function testGetMentionedUsersWithNotficationEnabledAndPunctuationMarks(): void
    {
        $userModel = new UserModel($this->container);
        $userMentionJob = new UserMentionJob($this->container);

        $this->assertNotFalse($userModel->create(['username' => 'user1']));
        $this->assertNotFalse($userModel->create(['username' => 'user2', 'name' => 'Foobar', 'notifications_enabled' => 1]));
        $this->assertNotFalse($userModel->create(['username' => 'user3.with.dot', 'notifications_enabled' => 1]));

        $users = $userMentionJob->getMentionedUsers('test @user2, test, @user3.with.dot.');
        $this->assertCount(2, $users);
        $this->assertEquals('user2', $users[0]['username']);
        $this->assertEquals('Foobar', $users[0]['name']);
        $this->assertEquals('', $users[0]['email']);
        $this->assertEquals('', $users[0]['language']);

        $this->assertEquals('user3.with.dot', $users[1]['username']);
        $this->assertEquals('', $users[1]['name']);
        $this->assertEquals('', $users[1]['email']);
        $this->assertEquals('', $users[1]['language']);
    }

    public function testGetMentionedUsersWithNotficationEnabledAndUserLoggedIn(): void
    {
        $_SESSION['user'] = ['id' => 3];
        $userModel = new UserModel($this->container);
        $userMentionJob = new UserMentionJob($this->container);

        $this->assertNotFalse($userModel->create(['username' => 'user1']));
        $this->assertNotFalse($userModel->create(['username' => 'user2', 'name' => 'Foobar', 'notifications_enabled' => 1]));

        $this->assertEmpty($userMentionJob->getMentionedUsers('test @user2'));
    }

    public function testFireEventsWithMultipleMentions(): void
    {
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $userModel = new UserModel($this->container);
        $userMentionJob = new UserMentionJob($this->container);
        $event = new TaskEvent(['task' => ['project_id' => 1]]);

        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'name' => 'User 1', 'notifications_enabled' => 1]));
        $this->assertEquals(3, $userModel->create(['username' => 'user2', 'name' => 'User 2', 'notifications_enabled' => 1]));

        $this->assertEquals(1, $projectModel->create(['name' => 'P1']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_MEMBER));

        $this->container['dispatcher']->addListener(TaskModel::EVENT_USER_MENTION, [$this, 'onUserMention']);

        $userMentionJob->execute('test @user1 @user2', TaskModel::EVENT_USER_MENTION, $event->getAll());

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
    }

    public function onUserMention($event): void
    {
        $this->assertInstanceOf(GenericEvent::class, $event);
        $this->assertEquals(['id' => '3', 'username' => 'user2', 'name' => 'User 2', 'email' => null, 'language' => null, 'role' => Role::APP_USER], $event['mention']);
    }
}
