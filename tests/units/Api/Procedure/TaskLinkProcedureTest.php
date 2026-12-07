<?php

namespace KanboardTests\units\Api\Procedure;

use Kanboard\Api\Procedure\TaskLinkProcedure;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskLinkModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskLinkProcedureTest extends Base
{
    public function testGetAllTaskLinksHidesTasksOfInaccessibleProjectsForUsers()
    {
        $this->createLinkedTasks();
        $_SESSION['user'] = (new UserModel($this->container))->getById(2);

        $links = (new TaskLinkProcedure($this->container))->getAllTaskLinks(1);

        $this->assertCount(1, $links);
        $this->assertEquals(2, $links[0]['task_id']);
        $this->assertEquals('Task A2', $links[0]['title']);
    }

    public function testGetAllTaskLinksReturnsEveryLinkWithApplicationCredentials()
    {
        $this->createLinkedTasks();

        $links = (new TaskLinkProcedure($this->container))->getAllTaskLinks(1);

        $this->assertCount(2, $links);
    }

    private function createLinkedTasks()
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(array('username' => 'viewer')));
        $this->assertEquals(1, $projectModel->create(array('name' => 'Project A')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Project B')));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_VIEWER));
        $this->assertEquals(1, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Task A1')));
        $this->assertEquals(2, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Task A2')));
        $this->assertEquals(3, $taskCreationModel->create(array('project_id' => 2, 'title' => 'Task B1')));
        $this->assertNotFalse($taskLinkModel->create(1, 2, 1));
        $this->assertNotFalse($taskLinkModel->create(1, 3, 1));
    }
}
