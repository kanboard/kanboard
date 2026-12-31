<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\UserModel;
use Kanboard\Model\GroupModel;
use Kanboard\Model\GroupMemberModel;
use Kanboard\Model\ProjectGroupRoleModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\ProjectPermissionModel;
use Kanboard\Core\Security\Role;

class ProjectUserRoleTest extends Base
{
    public function testAddUser(): void
    {
        $projectModel = new ProjectModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertTrue($userRoleModel->addUser(1, 1, Role::PROJECT_VIEWER));
        $this->assertFalse($userRoleModel->addUser(1, 1, Role::PROJECT_VIEWER));

        $users = $userRoleModel->getUsers(1);
        $this->assertCount(1, $users);
        $this->assertEquals(1, $users[0]['id']);
        $this->assertEquals('admin', $users[0]['username']);
        $this->assertEquals('', $users[0]['name']);
        $this->assertEquals(Role::PROJECT_VIEWER, $users[0]['role']);
    }

    public function testRemoveUser(): void
    {
        $projectModel = new ProjectModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertTrue($userRoleModel->addUser(1, 1, Role::PROJECT_MEMBER));
        $this->assertTrue($userRoleModel->removeUser(1, 1));
        $this->assertFalse($userRoleModel->removeUser(1, 1));

        $this->assertEmpty($userRoleModel->getUsers(1));
    }

    public function testChangeRole(): void
    {
        $projectModel = new ProjectModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertTrue($userRoleModel->addUser(1, 1, Role::PROJECT_VIEWER));
        $this->assertTrue($userRoleModel->changeUserRole(1, 1, Role::PROJECT_MANAGER));

        $users = $userRoleModel->getUsers(1);
        $this->assertCount(1, $users);
        $this->assertEquals(1, $users[0]['id']);
        $this->assertEquals('admin', $users[0]['username']);
        $this->assertEquals('', $users[0]['name']);
        $this->assertEquals(Role::PROJECT_MANAGER, $users[0]['role']);
    }

    public function testGetRole(): void
    {
        $projectModel = new ProjectModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEmpty($userRoleModel->getUserRole(1, 1));

        $this->assertTrue($userRoleModel->addUser(1, 1, Role::PROJECT_VIEWER));
        $this->assertEquals(Role::PROJECT_VIEWER, $userRoleModel->getUserRole(1, 1));

        $this->assertTrue($userRoleModel->changeUserRole(1, 1, Role::PROJECT_MEMBER));
        $this->assertEquals(Role::PROJECT_MEMBER, $userRoleModel->getUserRole(1, 1));

        $this->assertTrue($userRoleModel->changeUserRole(1, 1, Role::PROJECT_MANAGER));
        $this->assertEquals(Role::PROJECT_MANAGER, $userRoleModel->getUserRole(1, 1));

        $this->assertEquals('', $userRoleModel->getUserRole(1, 2));
    }

    public function testGetRoleWithGroups(): void
    {
        $projectModel = new ProjectModel($this->container);
        $groupModel = new GroupModel($this->container);
        $groupRoleModel = new ProjectGroupRoleModel($this->container);
        $groupMemberModel = new GroupMemberModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $groupModel->create('Group A'));

        $this->assertTrue($groupMemberModel->addUser(1, 1));
        $this->assertTrue($groupRoleModel->addGroup(1, 1, Role::PROJECT_VIEWER));

        $this->assertEquals(Role::PROJECT_VIEWER, $userRoleModel->getUserRole(1, 1));
        $this->assertEquals('', $userRoleModel->getUserRole(1, 2));
    }

    public function testGetActiveProjectRolesByUserMatchesGetUserRole(): void
    {
        $projectModel = new ProjectModel($this->container);
        $userModel = new UserModel($this->container);
        $groupModel = new GroupModel($this->container);
        $groupMemberModel = new GroupMemberModel($this->container);
        $groupRoleModel = new ProjectGroupRoleModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $groupModel->create('Group A'));
        $this->assertEquals(2, $groupModel->create('Group B'));
        $this->assertTrue($groupMemberModel->addUser(1, 2));
        $this->assertTrue($groupMemberModel->addUser(2, 2));

        $groupRoles = [null, Role::PROJECT_VIEWER, Role::PROJECT_MEMBER, Role::PROJECT_MANAGER];
        $expected = [];

        foreach ([null, Role::PROJECT_VIEWER, 'Custom Role'] as $userRole) {
            foreach ($groupRoles as $groupRoleA) {
                foreach ($groupRoles as $groupRoleB) {
                    $projectId = $projectModel->create(['name' => 'Project']);

                    if ($userRole !== null) {
                        $this->assertTrue($userRoleModel->addUser($projectId, 2, $userRole));
                    }

                    if ($groupRoleA !== null) {
                        $this->assertTrue($groupRoleModel->addGroup($projectId, 1, $groupRoleA));
                    }

                    if ($groupRoleB !== null) {
                        $this->assertTrue($groupRoleModel->addGroup($projectId, 2, $groupRoleB));
                    }

                    $role = $userRoleModel->getUserRole($projectId, 2);

                    if ($role !== '') {
                        $expected[$projectId] = $role;
                    }
                }
            }
        }

        $projectId = $projectModel->create(['name' => 'Inactive project']);
        $this->assertTrue($userRoleModel->addUser($projectId, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($projectModel->disable($projectId));

        $roles = $userRoleModel->getActiveProjectRolesByUser(2);
        ksort($roles);

        $this->assertCount(47, $expected);
        $this->assertSame($expected, $roles);
    }

    public function testGetAssignableUsersWithDisabledUsers(): void
    {
        $projectModel = new ProjectModel($this->container);
        $userModel = new UserModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'name' => 'User1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user2', 'name' => 'User2']));

        $this->assertTrue($userRoleModel->addUser(1, 1, Role::PROJECT_MEMBER));
        $this->assertTrue($userRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($userRoleModel->addUser(1, 3, Role::PROJECT_MEMBER));

        $users = $userRoleModel->getAssignableUsers(1);
        $this->assertCount(3, $users);

        $this->assertEquals('admin', $users[1]);
        $this->assertEquals('User1', $users[2]);
        $this->assertEquals('User2', $users[3]);

        $this->assertTrue($userModel->disable(2));

        $users = $userRoleModel->getAssignableUsers(1);
        $this->assertCount(2, $users);

        $this->assertEquals('admin', $users[1]);
        $this->assertEquals('User2', $users[3]);
    }

    public function testGetAssignableUsersWithoutGroups(): void
    {
        $projectModel = new ProjectModel($this->container);
        $userModel = new UserModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'name' => 'User1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user2', 'name' => 'User2']));

        $this->assertTrue($userRoleModel->addUser(1, 1, Role::PROJECT_MEMBER));
        $this->assertTrue($userRoleModel->addUser(1, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($userRoleModel->addUser(1, 3, Role::PROJECT_VIEWER));

        $users = $userRoleModel->getAssignableUsers(1);
        $this->assertCount(2, $users);

        $this->assertEquals('admin', $users[1]);
        $this->assertEquals('User1', $users[2]);
    }

    public function testGetAssignableUsersWithGroups(): void
    {
        $projectModel = new ProjectModel($this->container);
        $userModel = new UserModel($this->container);
        $groupModel = new GroupModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);
        $groupRoleModel = new ProjectGroupRoleModel($this->container);
        $groupMemberModel = new GroupMemberModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'name' => 'User1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user2', 'name' => 'User2']));
        $this->assertEquals(4, $userModel->create(['username' => 'user3', 'name' => 'User3']));
        $this->assertEquals(5, $userModel->create(['username' => 'user4', 'name' => 'User4']));

        $this->assertTrue($userRoleModel->addUser(1, 1, Role::PROJECT_MEMBER));
        $this->assertTrue($userRoleModel->addUser(1, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($userRoleModel->addUser(1, 3, Role::PROJECT_VIEWER));

        $this->assertEquals(1, $groupModel->create('Group A'));
        $this->assertEquals(2, $groupModel->create('Group B'));

        $this->assertTrue($groupMemberModel->addUser(1, 4));
        $this->assertTrue($groupMemberModel->addUser(2, 5));

        $this->assertTrue($groupRoleModel->addGroup(1, 1, Role::PROJECT_VIEWER));
        $this->assertTrue($groupRoleModel->addGroup(1, 2, Role::PROJECT_MEMBER));

        $users = $userRoleModel->getAssignableUsers(1);
        $this->assertCount(3, $users);

        $this->assertEquals('admin', $users[1]);
        $this->assertEquals('User1', $users[2]);
        $this->assertEquals('User4', $users[5]);
    }

    public function testGetAssignableUsersGivesPrecedenceToUserRoleOverGroupRole(): void
    {
        $projectModel = new ProjectModel($this->container);
        $userModel = new UserModel($this->container);
        $groupModel = new GroupModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);
        $groupRoleModel = new ProjectGroupRoleModel($this->container);
        $groupMemberModel = new GroupMemberModel($this->container);
        $projectPermissionModel = new ProjectPermissionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'name' => 'User1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user2', 'name' => 'User2']));
        $this->assertEquals(4, $userModel->create(['username' => 'user3', 'name' => 'User3']));

        $this->assertEquals(1, $groupModel->create('Members'));
        $this->assertEquals(2, $groupModel->create('Viewers'));
        $this->assertTrue($groupRoleModel->addGroup(1, 1, Role::PROJECT_MEMBER));
        $this->assertTrue($groupRoleModel->addGroup(1, 2, Role::PROJECT_VIEWER));

        // Project viewer in a member group
        $this->assertTrue($userRoleModel->addUser(1, 2, Role::PROJECT_VIEWER));
        $this->assertTrue($groupMemberModel->addUser(1, 2));

        // Project manager in a viewer group
        $this->assertTrue($userRoleModel->addUser(1, 3, Role::PROJECT_MANAGER));
        $this->assertTrue($groupMemberModel->addUser(2, 3));

        // Group membership only
        $this->assertTrue($groupMemberModel->addUser(1, 4));

        $users = $userRoleModel->getAssignableUsers(1);
        $this->assertSame([3 => 'User2', 4 => 'User3'], $users);

        foreach ([1, 2, 3, 4] as $userId) {
            $this->assertSame(isset($users[$userId]), $projectPermissionModel->isAssignable(1, $userId), 'user_id='.$userId);
        }
    }

    public function testGetAssignableUsersList(): void
    {
        $projectModel = new ProjectModel($this->container);
        $userModel = new UserModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Test2']));

        $this->assertEquals(2, $userModel->create(['username' => 'user1', 'name' => 'User1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user2', 'name' => 'User2']));

        $this->assertTrue($userRoleModel->addUser(2, 1, Role::PROJECT_MEMBER));
        $this->assertTrue($userRoleModel->addUser(1, 1, Role::PROJECT_MEMBER));
        $this->assertTrue($userRoleModel->addUser(1, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($userRoleModel->addUser(1, 3, Role::PROJECT_VIEWER));

        $users = $userRoleModel->getAssignableUsersList(1);
        $this->assertCount(3, $users);

        $this->assertEquals('Unassigned', $users[0]);
        $this->assertEquals('admin', $users[1]);
        $this->assertEquals('User1', $users[2]);

        $users = $userRoleModel->getAssignableUsersList(1, true, true, true);
        $this->assertCount(4, $users);

        $this->assertEquals('Unassigned', $users[0]);
        $this->assertEquals('Everybody', $users[-1]);
        $this->assertEquals('admin', $users[1]);
        $this->assertEquals('User1', $users[2]);

        $users = $userRoleModel->getAssignableUsersList(2, true, true, true);
        $this->assertCount(1, $users);

        $this->assertEquals('admin', $users[1]);
    }

    public function testGetProjectsByUser(): void
    {
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $groupModel = new GroupModel($this->container);
        $groupMemberModel = new GroupMemberModel($this->container);
        $groupRoleModel = new ProjectGroupRoleModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Project 1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project 2']));

        $this->assertEquals(2, $userModel->create(['username' => 'user 1', 'name' => 'User #1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user 2']));
        $this->assertEquals(4, $userModel->create(['username' => 'user 3']));
        $this->assertEquals(5, $userModel->create(['username' => 'user 4']));
        $this->assertEquals(6, $userModel->create(['username' => 'user 5', 'name' => 'User #5']));
        $this->assertEquals(7, $userModel->create(['username' => 'user 6']));

        $this->assertEquals(1, $groupModel->create('Group C'));
        $this->assertEquals(2, $groupModel->create('Group B'));
        $this->assertEquals(3, $groupModel->create('Group A'));

        $this->assertTrue($groupMemberModel->addUser(1, 4));
        $this->assertTrue($groupMemberModel->addUser(2, 5));
        $this->assertTrue($groupMemberModel->addUser(3, 3));
        $this->assertTrue($groupMemberModel->addUser(3, 2));

        $this->assertTrue($groupRoleModel->addGroup(1, 1, Role::PROJECT_VIEWER));
        $this->assertTrue($groupRoleModel->addGroup(2, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($groupRoleModel->addGroup(1, 3, Role::PROJECT_MANAGER));

        $this->assertTrue($userRoleModel->addUser(1, 6, Role::PROJECT_MANAGER));
        $this->assertTrue($userRoleModel->addUser(2, 6, Role::PROJECT_MEMBER));
        $this->assertTrue($userRoleModel->addUser(2, 7, Role::PROJECT_MEMBER));

        $projects = $userRoleModel->getProjectsByUser(2);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 1', $projects[1]);

        $projects = $userRoleModel->getProjectsByUser(3);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 1', $projects[1]);

        $projects = $userRoleModel->getProjectsByUser(4);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 1', $projects[1]);

        $projects = $userRoleModel->getProjectsByUser(5);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 2', $projects[2]);

        $projects = $userRoleModel->getProjectsByUser(6);
        $this->assertCount(2, $projects);
        $this->assertEquals('Project 1', $projects[1]);
        $this->assertEquals('Project 2', $projects[2]);

        $projects = $userRoleModel->getProjectsByUser(7);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 2', $projects[2]);
    }

    public function testGetActiveProjectsByUser(): void
    {
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $groupModel = new GroupModel($this->container);
        $groupMemberModel = new GroupMemberModel($this->container);
        $groupRoleModel = new ProjectGroupRoleModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Project 1', 'is_active' => 0]));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project 2']));

        $this->assertEquals(2, $userModel->create(['username' => 'user 1', 'name' => 'User #1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user 2']));
        $this->assertEquals(4, $userModel->create(['username' => 'user 3']));
        $this->assertEquals(5, $userModel->create(['username' => 'user 4']));
        $this->assertEquals(6, $userModel->create(['username' => 'user 5', 'name' => 'User #5']));
        $this->assertEquals(7, $userModel->create(['username' => 'user 6']));

        $this->assertEquals(1, $groupModel->create('Group C'));
        $this->assertEquals(2, $groupModel->create('Group B'));
        $this->assertEquals(3, $groupModel->create('Group A'));

        $this->assertTrue($groupMemberModel->addUser(1, 4));
        $this->assertTrue($groupMemberModel->addUser(2, 5));
        $this->assertTrue($groupMemberModel->addUser(3, 3));
        $this->assertTrue($groupMemberModel->addUser(3, 2));

        $this->assertTrue($groupRoleModel->addGroup(1, 1, Role::PROJECT_VIEWER));
        $this->assertTrue($groupRoleModel->addGroup(2, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($groupRoleModel->addGroup(1, 3, Role::PROJECT_MANAGER));

        $this->assertTrue($userRoleModel->addUser(1, 6, Role::PROJECT_MANAGER));
        $this->assertTrue($userRoleModel->addUser(2, 6, Role::PROJECT_MEMBER));
        $this->assertTrue($userRoleModel->addUser(2, 7, Role::PROJECT_MEMBER));

        $projects = $userRoleModel->getProjectsByUser(2, [ProjectModel::ACTIVE]);
        $this->assertCount(0, $projects);

        $projects = $userRoleModel->getProjectsByUser(3, [ProjectModel::ACTIVE]);
        $this->assertCount(0, $projects);

        $projects = $userRoleModel->getProjectsByUser(4, [ProjectModel::ACTIVE]);
        $this->assertCount(0, $projects);

        $projects = $userRoleModel->getProjectsByUser(5, [ProjectModel::ACTIVE]);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 2', $projects[2]);

        $projects = $userRoleModel->getProjectsByUser(6, [ProjectModel::ACTIVE]);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 2', $projects[2]);

        $projects = $userRoleModel->getProjectsByUser(7, [ProjectModel::ACTIVE]);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 2', $projects[2]);
    }

    public function testGetInactiveProjectsByUser(): void
    {
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $groupModel = new GroupModel($this->container);
        $groupMemberModel = new GroupMemberModel($this->container);
        $groupRoleModel = new ProjectGroupRoleModel($this->container);
        $userRoleModel = new ProjectUserRoleModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Project 1', 'is_active' => 0]));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project 2']));

        $this->assertEquals(2, $userModel->create(['username' => 'user 1', 'name' => 'User #1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user 2']));
        $this->assertEquals(4, $userModel->create(['username' => 'user 3']));
        $this->assertEquals(5, $userModel->create(['username' => 'user 4']));
        $this->assertEquals(6, $userModel->create(['username' => 'user 5', 'name' => 'User #5']));
        $this->assertEquals(7, $userModel->create(['username' => 'user 6']));

        $this->assertEquals(1, $groupModel->create('Group C'));
        $this->assertEquals(2, $groupModel->create('Group B'));
        $this->assertEquals(3, $groupModel->create('Group A'));

        $this->assertTrue($groupMemberModel->addUser(1, 4));
        $this->assertTrue($groupMemberModel->addUser(2, 5));
        $this->assertTrue($groupMemberModel->addUser(3, 3));
        $this->assertTrue($groupMemberModel->addUser(3, 2));

        $this->assertTrue($groupRoleModel->addGroup(1, 1, Role::PROJECT_VIEWER));
        $this->assertTrue($groupRoleModel->addGroup(2, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($groupRoleModel->addGroup(1, 3, Role::PROJECT_MANAGER));

        $this->assertTrue($userRoleModel->addUser(1, 6, Role::PROJECT_MANAGER));
        $this->assertTrue($userRoleModel->addUser(2, 6, Role::PROJECT_MEMBER));
        $this->assertTrue($userRoleModel->addUser(2, 7, Role::PROJECT_MEMBER));

        $projects = $userRoleModel->getProjectsByUser(2, [ProjectModel::INACTIVE]);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 1', $projects[1]);

        $projects = $userRoleModel->getProjectsByUser(3, [ProjectModel::INACTIVE]);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 1', $projects[1]);

        $projects = $userRoleModel->getProjectsByUser(4, [ProjectModel::INACTIVE]);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 1', $projects[1]);

        $projects = $userRoleModel->getProjectsByUser(5, [ProjectModel::INACTIVE]);
        $this->assertCount(0, $projects);

        $projects = $userRoleModel->getProjectsByUser(6, [ProjectModel::INACTIVE]);
        $this->assertCount(1, $projects);
        $this->assertEquals('Project 1', $projects[1]);

        $projects = $userRoleModel->getProjectsByUser(7, [ProjectModel::INACTIVE]);
        $this->assertCount(0, $projects);
    }
}
