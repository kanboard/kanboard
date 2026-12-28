<?php

namespace KanboardTests\units\Api\Procedure;

use Kanboard\Api\Procedure\MeProcedure;
use Kanboard\Api\Procedure\ProjectPermissionProcedure;
use Kanboard\Core\Security\Role;
use Kanboard\Model\GroupModel;
use Kanboard\Model\ProjectGroupRoleModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class ProjectPermissionProcedureTest extends Base
{
    public function testAddProjectUserRefusesPersonalProject(): void
    {
        $this->createPersonalProjectAndLogInAsOwner();

        $this->assertFalse((new ProjectPermissionProcedure($this->container))->addProjectUser(1, 1, Role::PROJECT_MEMBER));
        $this->assertEquals('', (new ProjectUserRoleModel($this->container))->getUserRole(1, 1));
    }

    public function testAddProjectGroupRefusesPersonalProject(): void
    {
        $this->createPersonalProjectAndLogInAsOwner();

        $this->assertFalse((new ProjectPermissionProcedure($this->container))->addProjectGroup(1, 1, Role::PROJECT_MEMBER));
        $this->assertSame([], (new ProjectGroupRoleModel($this->container))->getGroups(1));
    }

    public function testChangeRolesRefusesPersonalProject(): void
    {
        $this->createPersonalProjectAndLogInAsOwner();
        $this->assertTrue((new ProjectUserRoleModel($this->container))->addUser(1, 1, Role::PROJECT_VIEWER));
        $this->assertTrue((new ProjectGroupRoleModel($this->container))->addGroup(1, 1, Role::PROJECT_VIEWER));
        $procedure = new ProjectPermissionProcedure($this->container);

        $this->assertFalse($procedure->changeProjectUserRole(1, 1, Role::PROJECT_MANAGER));
        $this->assertFalse($procedure->changeProjectGroupRole(1, 1, Role::PROJECT_MANAGER));
        $this->assertEquals(Role::PROJECT_VIEWER, (new ProjectUserRoleModel($this->container))->getUserRole(1, 1));
        $this->assertEquals(Role::PROJECT_VIEWER, (new ProjectGroupRoleModel($this->container))->getGroups(1)[0]['role']);
    }

    public function testRemoveMembersFromPersonalProject(): void
    {
        $this->createPersonalProjectAndLogInAsOwner();
        $this->assertTrue((new ProjectUserRoleModel($this->container))->addUser(1, 1, Role::PROJECT_MEMBER));
        $this->assertTrue((new ProjectGroupRoleModel($this->container))->addGroup(1, 1, Role::PROJECT_MEMBER));
        $procedure = new ProjectPermissionProcedure($this->container);

        $this->assertTrue($procedure->removeProjectUser(1, 1));
        $this->assertTrue($procedure->removeProjectGroup(1, 1));
        $this->assertEquals([2 => 'owner'], (array) $procedure->getProjectUsers(1));
    }

    public function testRemoveProjectUserRefusesPersonalProjectOwner(): void
    {
        $this->createPersonalProjectAndLogInAsOwner();
        $procedure = new ProjectPermissionProcedure($this->container);

        $this->assertFalse($procedure->removeProjectUser(1, 2));
        $this->assertEquals(Role::PROJECT_MANAGER, (new ProjectUserRoleModel($this->container))->getUserRole(1, 2));

        unset($_SESSION['user']);

        $this->assertFalse($procedure->removeProjectUser(1, 2));
        $this->assertEquals(Role::PROJECT_MANAGER, (new ProjectUserRoleModel($this->container))->getUserRole(1, 2));
    }

    public function testManageMembersOfTeamProject(): void
    {
        $this->assertEquals(2, (new UserModel($this->container))->create(['username' => 'member']));
        $this->assertEquals(1, (new GroupModel($this->container))->create('Group'));
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Team project']));
        $procedure = new ProjectPermissionProcedure($this->container);

        $this->assertTrue($procedure->addProjectUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($procedure->addProjectGroup(1, 1, Role::PROJECT_MEMBER));
        $this->assertTrue($procedure->changeProjectUserRole(1, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($procedure->changeProjectGroupRole(1, 1, Role::PROJECT_VIEWER));
        $this->assertEquals(Role::PROJECT_MANAGER, (new ProjectUserRoleModel($this->container))->getUserRole(1, 2));
        $this->assertEquals(Role::PROJECT_VIEWER, (new ProjectGroupRoleModel($this->container))->getGroups(1)[0]['role']);
    }

    private function createPersonalProjectAndLogInAsOwner(): void
    {
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'owner']));
        $this->assertEquals(1, (new GroupModel($this->container))->create('Group'));

        $_SESSION['user'] = $userModel->getById(2);

        $this->assertEquals(1, (new MeProcedure($this->container))->createMyPrivateProject('Personal project'));
    }
}
