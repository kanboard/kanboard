<?php

namespace KanboardTests\units\Api\Procedure;

use Kanboard\Api\Procedure\TaskProcedure;
use Kanboard\Core\Security\Role;
use KanboardTests\units\Base;

class TaskProcedureTest extends Base
{
    public function testMemberCannotGainRemovalPermissionByMovingAnotherUsersTask(): void
    {
        $this->createProjectsAndTask();
        $before = $this->container['taskFinderModel']->getById(1);
        $tags = $this->container['taskTagModel']->getList(1);
        $this->assertNotEmpty($tags);

        $this->assertFalse((new TaskProcedure($this->container))->moveTaskToProject(1, 2));

        $this->assertSame($before, $this->container['taskFinderModel']->getById(1));
        $this->assertSame($tags, $this->container['taskTagModel']->getList(1));
        $this->assertEmpty($this->container['tagModel']->getAllByProject(2));
    }

    public function testMemberCanMoveOwnTaskToPersonalProject(): void
    {
        $this->createProjectsAndTask(creatorId: 2);

        $this->assertTrue((new TaskProcedure($this->container))->moveTaskToProject(1, 2));
        $this->assertEquals(2, $this->container['taskFinderModel']->getProjectId(1));
    }

    public function testMemberCanMoveAnotherUsersTaskBetweenTeamProjectsAsMember(): void
    {
        $this->createProjectsAndTask();
        $this->assertEquals(3, $this->container['projectModel']->create(['name' => 'Team']));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(3, 2, Role::PROJECT_MEMBER));

        $this->assertTrue((new TaskProcedure($this->container))->moveTaskToProject(1, 3));
        $this->assertEquals(3, $this->container['taskFinderModel']->getProjectId(1));
    }

    public function testApplicationCredentialsCanMoveTasksWithoutAUserSession(): void
    {
        $this->createProjectsAndTask();
        unset($_SESSION['user']);

        $this->assertTrue((new TaskProcedure($this->container))->moveTaskToProject(1, 2));
        $this->assertEquals(2, $this->container['taskFinderModel']->getProjectId(1));
    }

    private function createProjectsAndTask(int $creatorId = 1): void
    {
        $this->assertEquals(2, $this->container['userModel']->create(['username' => 'member']));
        $this->assertEquals(1, $this->container['projectModel']->create(['name' => 'Source'], 1, true));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(2, $this->container['projectModel']->create(['name' => 'Personal', 'is_private' => 1], 2, true));
        $this->assertEquals(1, $this->container['taskCreationModel']->create([
            'title' => 'Task',
            'project_id' => 1,
            'creator_id' => $creatorId,
            'tags' => ['Source tag'],
        ]));

        $_SESSION['user'] = $this->container['userModel']->getById(2);
    }
}
