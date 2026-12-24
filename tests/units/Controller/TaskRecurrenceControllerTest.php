<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskRecurrenceController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ColumnRestrictionModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskRecurrenceControllerTest extends Base
{
    public function testUpdateOnlyChangesRecurrenceFields(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A1']));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'member',
        ];

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['task_id' => 1],
            [
                'csrf_token'        => $this->container['token']->getCSRFToken(),
                'id'                => 1,
                'project_id'        => 2,
                'title'             => 'Changed',
                'column_id'         => 6,
                'is_active'         => 0,
                'recurrence_status' => TaskModel::RECURRING_STATUS_PENDING,
                'recurrence_factor' => 2,
            ]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();

        $this->container['response']
            ->expects($this->once())
            ->method('redirect');

        $controller = new TaskRecurrenceController($this->container);
        $controller->update();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(1, $task['project_id']);
        $this->assertEquals('Task A1', $task['title']);
        $this->assertEquals(1, $task['column_id']);
        $this->assertEquals(1, $task['is_active']);
        $this->assertEquals(TaskModel::RECURRING_STATUS_PENDING, $task['recurrence_status']);
        $this->assertEquals(2, $task['recurrence_factor']);
    }

    public function testUpdateRejectsRequestWithoutCSRFToken(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A1']));
        $this->assertTrue($this->container['db']->table(TaskModel::TABLE)->eq('id', 1)->update(['date_modification' => 1000]));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'member',
        ];

        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['task_id' => 1]);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();
        $this->container['response']->expects($this->never())->method('redirect');
        $this->container['response']->expects($this->never())->method('html');

        try {
            (new TaskRecurrenceController($this->container))->update();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
        }

        $this->assertEquals(1000, $this->container['taskFinderModel']->getById(1)['date_modification']);
    }

    public function testUpdateCannotEnableRecurrenceWithTaskCreationRestriction(): void
    {
        $this->createTaskForCustomRole(TaskModel::RECURRING_STATUS_NONE);
        $this->restrictTaskCreationForCustomRole();
        $this->buildRecurrenceRequest(['recurrence_status' => TaskModel::RECURRING_STATUS_PENDING, 'recurrence_trigger' => TaskModel::RECURRING_TRIGGER_CLOSE], false);

        try {
            (new TaskRecurrenceController($this->container))->update();
            $this->fail('A custom role without task creation must not be able to enable a recurrence');
        } catch (AccessForbiddenException) {
            $this->assertEquals(TaskModel::RECURRING_STATUS_NONE, $this->container['taskFinderModel']->getById(1)['recurrence_status']);
        }
    }

    public function testUpdateCannotReenableProcessedRecurrenceWithTaskCreationRestriction(): void
    {
        $this->createTaskForCustomRole(TaskModel::RECURRING_STATUS_PROCESSED);
        $this->restrictTaskCreationForCustomRole();
        $this->buildRecurrenceRequest(['recurrence_status' => TaskModel::RECURRING_STATUS_PENDING], false);

        try {
            (new TaskRecurrenceController($this->container))->update();
            $this->fail('A custom role without task creation must not be able to enable a recurrence again');
        } catch (AccessForbiddenException) {
            $this->assertEquals(TaskModel::RECURRING_STATUS_PROCESSED, $this->container['taskFinderModel']->getById(1)['recurrence_status']);
        }
    }

    public function testUpdateCannotEnableRecurrenceWhenFirstColumnIsBlockedForCustomRole(): void
    {
        $this->createTaskForCustomRole(TaskModel::RECURRING_STATUS_NONE, 2);
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $this->assertEquals(1, $columnRestrictionModel->create(1, 1, 1, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));
        $this->buildRecurrenceRequest(['recurrence_status' => TaskModel::RECURRING_STATUS_PENDING], false);

        try {
            (new TaskRecurrenceController($this->container))->update();
            $this->fail('Recurring tasks are created in the first column, so its restrictions must be applied');
        } catch (AccessForbiddenException) {
            $this->assertEquals(TaskModel::RECURRING_STATUS_NONE, $this->container['taskFinderModel']->getById(1)['recurrence_status']);
        }
    }

    public function testUpdatePendingRecurrenceWithTaskCreationRestriction(): void
    {
        $this->createTaskForCustomRole(TaskModel::RECURRING_STATUS_PENDING);
        $this->restrictTaskCreationForCustomRole();
        $this->buildRecurrenceRequest(['recurrence_status' => TaskModel::RECURRING_STATUS_PENDING, 'recurrence_factor' => 3], true);

        (new TaskRecurrenceController($this->container))->update();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(TaskModel::RECURRING_STATUS_PENDING, $task['recurrence_status']);
        $this->assertEquals(3, $task['recurrence_factor']);
    }

    public function testUpdateDisablesRecurrenceWithTaskCreationRestriction(): void
    {
        $this->createTaskForCustomRole(TaskModel::RECURRING_STATUS_PENDING);
        $this->restrictTaskCreationForCustomRole();
        $this->buildRecurrenceRequest(['recurrence_status' => TaskModel::RECURRING_STATUS_NONE], true);

        (new TaskRecurrenceController($this->container))->update();

        $this->assertEquals(TaskModel::RECURRING_STATUS_NONE, $this->container['taskFinderModel']->getById(1)['recurrence_status']);
    }

    private function createTaskForCustomRole(int $recurrenceStatus, int $columnId = 1): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, 'Custom Role'));
        $this->assertEquals(1, $taskCreationModel->create([
            'project_id' => 1,
            'column_id' => $columnId,
            'title' => 'Task A1',
            'recurrence_status' => $recurrenceStatus,
        ]));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'member',
        ];
    }

    private function restrictTaskCreationForCustomRole(): void
    {
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_CREATION));
    }

    private function buildRecurrenceRequest(array $values, bool $expectRedirect): void
    {
        $values['csrf_token'] = $this->container['token']->getCSRFToken();

        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'POST'], ['task_id' => 1], $values);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();
        $this->container['response']->expects($expectRedirect ? $this->once() : $this->never())->method('redirect');
        $this->container['response']->expects($this->never())->method('html');
    }
}
