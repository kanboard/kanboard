<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\UserViewController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Controller\PageNotFoundException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\GroupMemberModel;
use Kanboard\Model\GroupModel;
use Kanboard\Model\ProjectGroupRoleModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\UserModel;
use Kanboard\Model\UserNotificationTypeModel;
use KanboardTests\units\Base;

class UserViewControllerTest extends Base
{
    public function testProfileIsVisibleToAdmin(): void
    {
        $this->createUsers();

        $this->assertStringContainsString('bob@example.org', $this->getProfile(1, 3));
    }

    public function testProfileIsVisibleToItsOwner(): void
    {
        $this->createUsers();

        $this->assertStringContainsString('alice@example.org', $this->getProfile(2, 2));
    }

    public function testProfileIsVisibleToDirectProjectMember(): void
    {
        $this->createUsers();

        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Shared project']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_VIEWER));

        $this->assertStringContainsString('bob@example.org', $this->getProfile(2, 3));
    }

    public function testProfileIsVisibleToGroupProjectMember(): void
    {
        $this->createUsers();

        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $projectGroupRoleModel = new ProjectGroupRoleModel($this->container);
        $groupModel = new GroupModel($this->container);
        $groupMemberModel = new GroupMemberModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Shared project']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $groupModel->create('Team'));
        $this->assertTrue($groupMemberModel->addUser(1, 3));
        $this->assertTrue($projectGroupRoleModel->addGroup(1, 1, Role::PROJECT_MEMBER));

        $this->assertStringContainsString('bob@example.org', $this->getProfile(2, 3));
    }

    public function testProfileIsHiddenWithoutSharedProject(): void
    {
        $this->createUsers();

        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Alice project']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Bob project']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($projectUserRoleModel->addUser(2, 3, Role::PROJECT_MANAGER));

        $this->expectException(PageNotFoundException::class);
        $this->getProfile(2, 3, false);
    }

    public function testAdminProfileIsHiddenFromRegularUser(): void
    {
        $this->createUsers();

        $this->expectException(PageNotFoundException::class);
        $this->getProfile(2, 1, false);
    }

    public function testNotificationsRejectsPostWithoutCSRFToken(): void
    {
        $this->createUserWithNotifications();

        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'POST'], ['user_id' => 2], ['notifications_filter' => '4']);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();
        $this->container['response']->expects($this->never())->method('redirect');
        $this->container['response']->expects($this->never())->method('html');

        try {
            (new UserViewController($this->container))->notifications();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
        }

        $this->assertEquals(1, $this->container['userModel']->getById(2)['notifications_enabled']);
        $this->assertSame(['email'], $this->getUserNotificationTypes(2));
    }

    public function testNotificationsWithCSRFToken(): void
    {
        $this->createUserWithNotifications();

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['user_id' => 2],
            [
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'notification_types' => ['web' => 'Web'],
            ]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();
        $this->container['response']->expects($this->once())->method('redirect');

        (new UserViewController($this->container))->notifications();

        $this->assertEquals(1, $this->container['userModel']->getById(2)['notifications_enabled']);
        $this->assertSame(['web'], $this->getUserNotificationTypes(2));
    }

    private function getProfile(int $viewer_id, int $user_id, bool $visible = true)
    {
        $this->container['userSession']->initialize($this->container['userModel']->getById($viewer_id));

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'GET'],
            ['user_id' => $user_id]
        );

        $html = null;
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['html'])
            ->getMock();
        $this->container['response']
            ->expects($visible ? $this->once() : $this->never())
            ->method('html')
            ->willReturnCallback(function ($data) use (&$html): void {
                $html = $data;
            });

        (new UserViewController($this->container))->profile();

        return $html;
    }

    private function createUsers(): void
    {
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'alice', 'email' => 'alice@example.org']));
        $this->assertEquals(3, $userModel->create(['username' => 'bob', 'email' => 'bob@example.org']));
    }

    private function createUserWithNotifications(): void
    {
        $this->createUsers();
        $this->container['userNotificationModel']->saveSettings(2, ['notification_types' => ['email' => 'Email']]);
        $this->container['userSession']->initialize($this->container['userModel']->getById(2));
    }

    private function getUserNotificationTypes(int $user_id): array
    {
        return $this->container['db']
            ->table(UserNotificationTypeModel::TABLE)
            ->eq('user_id', $user_id)
            ->findAllByColumn('notification_type');
    }
}
