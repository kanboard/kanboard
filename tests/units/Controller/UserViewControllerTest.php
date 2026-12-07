<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\UserViewController;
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
use KanboardTests\units\Base;

class UserViewControllerTest extends Base
{
    public function testProfileIsVisibleToAdmin()
    {
        $this->createUsers();

        $this->assertStringContainsString('bob@example.org', $this->getProfile(1, 3));
    }

    public function testProfileIsVisibleToItsOwner()
    {
        $this->createUsers();

        $this->assertStringContainsString('alice@example.org', $this->getProfile(2, 2));
    }

    public function testProfileIsVisibleToDirectProjectMember()
    {
        $this->createUsers();

        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(array('name' => 'Shared project')));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_VIEWER));

        $this->assertStringContainsString('bob@example.org', $this->getProfile(2, 3));
    }

    public function testProfileIsVisibleToGroupProjectMember()
    {
        $this->createUsers();

        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $projectGroupRoleModel = new ProjectGroupRoleModel($this->container);
        $groupModel = new GroupModel($this->container);
        $groupMemberModel = new GroupMemberModel($this->container);

        $this->assertEquals(1, $projectModel->create(array('name' => 'Shared project')));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $groupModel->create('Team'));
        $this->assertTrue($groupMemberModel->addUser(1, 3));
        $this->assertTrue($projectGroupRoleModel->addGroup(1, 1, Role::PROJECT_MEMBER));

        $this->assertStringContainsString('bob@example.org', $this->getProfile(2, 3));
    }

    public function testProfileIsHiddenWithoutSharedProject()
    {
        $this->createUsers();

        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(array('name' => 'Alice project')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Bob project')));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($projectUserRoleModel->addUser(2, 3, Role::PROJECT_MANAGER));

        $this->expectException(PageNotFoundException::class);
        $this->getProfile(2, 3, false);
    }

    public function testAdminProfileIsHiddenFromRegularUser()
    {
        $this->createUsers();

        $this->expectException(PageNotFoundException::class);
        $this->getProfile(2, 1, false);
    }

    private function getProfile($viewer_id, $user_id, $visible = true)
    {
        $this->container['userSession']->initialize($this->container['userModel']->getById($viewer_id));

        $this->container['request'] = new Request(
            $this->container,
            array('REQUEST_METHOD' => 'GET'),
            array('user_id' => $user_id)
        );

        $html = null;
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('html'))
            ->getMock();
        $this->container['response']
            ->expects($visible ? $this->once() : $this->never())
            ->method('html')
            ->willReturnCallback(function ($data) use (&$html) {
                $html = $data;
            });

        (new UserViewController($this->container))->profile();

        return $html;
    }

    private function createUsers()
    {
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(array('username' => 'alice', 'email' => 'alice@example.org')));
        $this->assertEquals(3, $userModel->create(array('username' => 'bob', 'email' => 'bob@example.org')));
    }
}
