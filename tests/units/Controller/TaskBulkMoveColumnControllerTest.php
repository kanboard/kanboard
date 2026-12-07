<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskBulkMoveColumnController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ColumnMoveRestrictionModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskBulkMoveColumnControllerTest extends Base
{
    public function testMoveTasks()
    {
        $this->createProjects();
        $this->buildRequest(array('task_ids' => '1', 'column_id' => 3, 'swimlane_id' => 1), 'redirect');

        $controller = new TaskBulkMoveColumnController($this->container);
        $controller->save();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(3, $task['column_id']);
    }

    public function testMoveTaskFromAnotherProject()
    {
        $this->createProjects();
        $this->buildRequest(array('task_ids' => '2', 'column_id' => 3, 'swimlane_id' => 1));

        $controller = new TaskBulkMoveColumnController($this->container);

        try {
            $controller->save();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException $e) {
        }

        $task = $this->container['taskFinderModel']->getById(2);
        $this->assertEquals(5, $task['column_id']);
    }

    public function testMoveTasksToColumnFromAnotherProject()
    {
        $this->createProjects();
        $this->buildRequest(array('task_ids' => '1', 'column_id' => 6, 'swimlane_id' => 2), 'redirect');

        $controller = new TaskBulkMoveColumnController($this->container);
        $controller->save();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(1, $task['column_id']);
        $this->assertEquals(1, $task['swimlane_id']);
    }

    public function testMoveAssignedAndUnassignedTasksWithOnlyAssignedColumnRestriction()
    {
        $this->createProjectWithOnlyAssignedMoveRestriction();

        // Moving own assigned task (id=1) between restricted columns 1 -> 2 succeeds
        $this->buildRequest(array('task_ids' => '1', 'column_id' => 2, 'swimlane_id' => 1), 'redirect');
        (new TaskBulkMoveColumnController($this->container))->save();
        $this->assertEquals(2, $this->container['taskFinderModel']->getById(1)['column_id']);

        // Moving unassigned task (id=2) between restricted columns 1 -> 2 is forbidden
        $this->buildRequest(array('task_ids' => '2', 'column_id' => 2, 'swimlane_id' => 1));
        try {
            (new TaskBulkMoveColumnController($this->container))->save();
            $this->fail('Moving an unassigned task must be forbidden when only_assigned is enabled');
        } catch (AccessForbiddenException $e) {
            $this->assertEquals(1, $this->container['taskFinderModel']->getById(2)['column_id']);
        }

        // Moving task assigned to another user (id=3) between restricted columns 1 -> 2 is forbidden
        $this->buildRequest(array('task_ids' => '3', 'column_id' => 2, 'swimlane_id' => 1));
        try {
            (new TaskBulkMoveColumnController($this->container))->save();
            $this->fail('Moving another user task must be forbidden when only_assigned is enabled');
        } catch (AccessForbiddenException $e) {
            $this->assertEquals(1, $this->container['taskFinderModel']->getById(3)['column_id']);
        }
    }

    public function testNoPartialMoveWhenOneSelectedTaskIsForbidden()
    {
        $this->createProjectWithOnlyAssignedMoveRestriction();

        // Batch containing an allowed own task (1) followed by a forbidden unassigned task (2)
        $this->buildRequest(array('task_ids' => '1,2', 'column_id' => 2, 'swimlane_id' => 1));
        try {
            (new TaskBulkMoveColumnController($this->container))->save();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException $e) {
            $this->assertEquals(1, $this->container['taskFinderModel']->getById(1)['column_id']);
            $this->assertEquals(1, $this->container['taskFinderModel']->getById(2)['column_id']);
        }
    }

    public function testMoveTaskForbiddenByRoleMoveRestriction()
    {
        $userModel = new UserModel($this->container);
        $this->assertEquals(2, $userModel->create(array('username' => 'restricted')));

        $this->assertEquals(1, (new ProjectModel($this->container))->create(array('name' => 'Project A')));
        $this->assertEquals(1, (new ProjectRoleModel($this->container))->create(1, 'Custom Role'));
        $this->assertEquals(1, (new ProjectRoleRestrictionModel($this->container))->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_MOVE));
        $this->assertTrue((new ProjectUserRoleModel($this->container))->addUser(1, 2, 'Custom Role'));

        $this->assertEquals(1, (new TaskCreationModel($this->container))->create(array('project_id' => 1, 'title' => 'Task 1', 'owner_id' => 2)));

        $_SESSION['user'] = array('id' => 2, 'role' => Role::APP_USER, 'username' => 'restricted');

        $this->buildRequest(array('task_ids' => '1', 'column_id' => 1, 'swimlane_id' => 1));
        $this->expectException(AccessForbiddenException::class);
        (new TaskBulkMoveColumnController($this->container))->save();
    }

    private function createProjectWithOnlyAssignedMoveRestriction()
    {
        $userModel = new UserModel($this->container);
        $this->assertEquals(2, $userModel->create(array('username' => 'restricted')));
        $this->assertEquals(3, $userModel->create(array('username' => 'other')));

        $this->assertEquals(1, (new ProjectModel($this->container))->create(array('name' => 'Project A')));
        $this->assertEquals(1, (new ProjectRoleModel($this->container))->create(1, 'Custom Role'));
        $this->assertEquals(1, (new ColumnMoveRestrictionModel($this->container))->create(1, 1, 1, 2, true));

        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, 'Custom Role'));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_MEMBER));

        $taskCreationModel = new TaskCreationModel($this->container);
        $this->assertEquals(1, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Own task', 'column_id' => 1, 'owner_id' => 2)));
        $this->assertEquals(2, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Unassigned task', 'column_id' => 1, 'owner_id' => 0)));
        $this->assertEquals(3, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Other task', 'column_id' => 1, 'owner_id' => 3)));

        $_SESSION['user'] = array(
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'restricted',
        );
    }

    private function buildRequest(array $values, $responseMethod = null)
    {
        $values['csrf_token'] = $this->container['token']->getCSRFToken();

        $this->container['request'] = new Request(
            $this->container,
            array('REQUEST_METHOD' => 'POST'),
            array('project_id' => 1),
            $values
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('redirect'))
            ->getMock();

        $this->container['response']
            ->expects($responseMethod === 'redirect' ? $this->once() : $this->never())
            ->method('redirect');
    }

    private function createProjects()
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(array('username' => 'member')));

        $this->assertEquals(1, $projectModel->create(array('name' => 'Project A')));
        $this->assertEquals(2, $projectModel->create(array('name' => 'Project B')));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $taskCreationModel->create(array('project_id' => 1, 'title' => 'Task A1')));
        $this->assertEquals(2, $taskCreationModel->create(array('project_id' => 2, 'title' => 'Task B1')));

        $_SESSION['user'] = array(
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'member',
        );
    }
}
