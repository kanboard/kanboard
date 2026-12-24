<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskCreationController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Core\Template;
use Kanboard\Model\ColumnRestrictionModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskCreationControllerTest extends Base
{
    public function testSaveIgnoresFieldsOutsideTheForm(): void
    {
        $this->createProjects();
        $this->buildRequest([
            'title'          => 'New task',
            'column_id'      => 1,
            'swimlane_id'    => 1,
            'project_id'     => 2,
            'creator_id'     => 3,
            'is_active'      => 0,
            'date_completed' => 123,
        ], 'redirect');

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $task = $this->container['taskFinderModel']->getById(2);
        $this->assertEquals('New task', $task['title']);
        $this->assertEquals(1, $task['project_id']);
        $this->assertEquals(2, $task['creator_id']);
        $this->assertEquals(1, $task['is_active']);
        $this->assertEmpty($task['date_completed']);
    }

    public function testSaveWithColumnFromAnotherProject(): void
    {
        $this->createProjects();
        $this->buildRequest(['title' => 'New task', 'column_id' => 6, 'swimlane_id' => 2], 'redirect');

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $this->assertEquals(1, $this->container['taskFinderModel']->countByProjectId(1));
        $this->assertEmpty($this->container['taskFinderModel']->getById(2));
    }

    public function testSaveWithUnassignableOwner(): void
    {
        $this->createProjects();
        $this->buildRequest(['title' => 'New task', 'column_id' => 1, 'swimlane_id' => 1, 'owner_id' => 3], 'html');

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $this->assertEmpty($this->container['taskFinderModel']->getById(2));
    }

    public function testSaveWithAssignableOwner(): void
    {
        $this->createProjects();
        $this->buildRequest(['title' => 'New task', 'column_id' => 1, 'swimlane_id' => 1, 'owner_id' => 2], 'redirect');

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $task = $this->container['taskFinderModel']->getById(2);
        $this->assertEquals(2, $task['owner_id']);
    }

    public function testSaveIgnoresOwnerWithAssigneeRestriction(): void
    {
        $this->createProjects();
        $this->restrictAssigneeForCustomRole();
        $this->buildRequest(['title' => 'New task', 'column_id' => 1, 'swimlane_id' => 1, 'owner_id' => 2], 'redirect');

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $task = $this->container['taskFinderModel']->getById(2);
        $this->assertEquals('New task', $task['title']);
        $this->assertEquals(0, $task['owner_id']);
    }

    public function testSaveAnotherTaskWithAssigneeRestriction(): void
    {
        $this->createProjects();
        $this->restrictAssigneeForCustomRole();
        $this->buildRequest(['title' => 'New task', 'column_id' => 1, 'swimlane_id' => 1, 'color_id' => 'blue', 'another_task' => 1], 'html');
        $params = $this->captureTemplateParams();

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $this->assertEquals(0, $this->container['taskFinderModel']->getById(2)['owner_id']);
        $this->assertSame(0, $params['task_creation/show']['values']['owner_id']);
    }

    public function testSaveWithBlockedFirstColumnForCustomRole(): void
    {
        $this->createProjects();
        $this->blockFirstColumnForCustomRole();
        $this->buildRequest(['title' => 'New task', 'column_id' => 1, 'swimlane_id' => 1], 'redirect');

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $this->assertEmpty($this->container['taskFinderModel']->getById(2));
    }

    public function testSaveWithZeroColumnWhenFirstColumnIsBlockedForCustomRole(): void
    {
        $this->createProjects();
        $this->blockFirstColumnForCustomRole();
        $this->buildRequest(['title' => 'New task', 'column_id' => '0', 'swimlane_id' => 1], 'redirect');

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $this->assertEmpty($this->container['taskFinderModel']->getById(2));
    }

    public function testSaveWithoutColumnWhenFirstColumnIsBlockedForCustomRole(): void
    {
        $this->createProjects();
        $this->blockFirstColumnForCustomRole();
        $this->buildRequest(['title' => 'New task', 'swimlane_id' => 1], 'redirect');

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $this->assertEmpty($this->container['taskFinderModel']->getById(2));
    }

    public function testSaveWithAllowedColumnWhenFirstColumnIsBlockedForCustomRole(): void
    {
        $this->createProjects();
        $this->blockFirstColumnForCustomRole();
        $this->buildRequest(['title' => 'New task', 'column_id' => 2, 'swimlane_id' => 1], 'redirect');

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $task = $this->container['taskFinderModel']->getById(2);
        $this->assertEquals('New task', $task['title']);
        $this->assertEquals(2, $task['column_id']);
    }

    public function testSaveRecurringTaskWithAllowedColumnWhenFirstColumnIsBlockedForCustomRole(): void
    {
        $this->createProjects();
        $this->blockFirstColumnForCustomRole();
        $this->buildRequest([
            'title'              => 'New task',
            'column_id'          => 2,
            'swimlane_id'        => 1,
            'recurrence_status'  => TaskModel::RECURRING_STATUS_PENDING,
            'recurrence_trigger' => TaskModel::RECURRING_TRIGGER_CLOSE,
        ], 'none');

        $controller = new TaskCreationController($this->container);

        try {
            $controller->save();
            $this->fail('Recurring tasks are created in the first column, so its restrictions must be applied');
        } catch (AccessForbiddenException) {
            $this->assertEmpty($this->container['taskFinderModel']->getById(2));
        }
    }

    public function testDuplicateProjectsToProjectsWhereUserIsMember(): void
    {
        $this->createProjects();
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(2, 2, Role::PROJECT_MEMBER));
        $this->buildRequest(['task_id' => 1, 'project_ids' => [2]], 'redirect');

        $controller = new TaskCreationController($this->container);
        $controller->duplicateProjects();

        $this->assertEquals(1, $this->container['taskFinderModel']->countByProjectId(2));
    }

    public function testDuplicateProjectsWithProjectWhereUserIsViewer(): void
    {
        $this->createProjects();
        $this->assertEquals(3, $this->container['projectModel']->create(['name' => 'Project C']));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(2, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(3, 2, Role::PROJECT_VIEWER));
        $this->buildRequest(['task_id' => 1, 'project_ids' => [2, 3]], 'none');

        $controller = new TaskCreationController($this->container);

        try {
            $controller->duplicateProjects();
            $this->fail('A project viewer must not be able to duplicate a task into the project');
        } catch (AccessForbiddenException) {
            // The allowed destination must not receive a copy either
            $this->assertEquals(0, $this->container['taskFinderModel']->countByProjectId(2));
            $this->assertEquals(0, $this->container['taskFinderModel']->countByProjectId(3));
        }
    }

    public function testDuplicateProjectsWithRecurringTaskWhenFirstColumnIsBlocked(): void
    {
        $this->createProjects();
        $this->assertEquals(1, $this->container['projectRoleModel']->create(2, 'Creator'));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(2, 2, 'Creator'));
        $this->assertEquals(1, $this->container['columnRestrictionModel']->create(2, 1, 5, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));
        $this->assertEquals(2, $this->container['taskCreationModel']->create([
            'project_id'         => 1,
            'column_id'          => 2,
            'title'              => 'Recurring task',
            'recurrence_status'  => TaskModel::RECURRING_STATUS_PENDING,
            'recurrence_trigger' => TaskModel::RECURRING_TRIGGER_CLOSE,
        ]));
        $this->buildRequest(['task_id' => 2, 'project_ids' => [2]], 'none');

        $controller = new TaskCreationController($this->container);

        try {
            $controller->duplicateProjects();
            $this->fail('Recurring tasks are created in the first column, so its restrictions must be applied');
        } catch (AccessForbiddenException) {
            $this->assertEquals(0, $this->container['taskFinderModel']->countByProjectId(2));
        }
    }

    public function testDuplicateProjectsListExcludesProjectsWhereUserIsViewer(): void
    {
        $this->createProjects();
        $this->assertEquals(3, $this->container['projectModel']->create(['name' => 'Project C']));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(2, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(3, 2, Role::PROJECT_VIEWER));
        $this->buildRequest([
            'title' => 'New task',
            'column_id' => 1,
            'swimlane_id' => 1,
            'duplicate_multiple_projects' => 1,
        ], 'html');

        $params = $this->captureTemplateParams();

        $controller = new TaskCreationController($this->container);
        $controller->save();

        $this->assertSame([2 => 'Project B'], $params['task_creation/duplicate_projects']['projects_list']);
    }

    private function captureTemplateParams()
    {
        $params = new \ArrayObject();

        $this->container['template'] = $this->createStub(Template::class);
        $this->container['template']
            ->method('render')
            ->willReturnCallback(function ($template, array $templateParams = []) use ($params): string {
                $params[$template] = $templateParams;
                return '';
            });

        return $params;
    }

    private function buildRequest(array $values, string $responseMethod): void
    {
        $values['csrf_token'] = $this->container['token']->getCSRFToken();

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 1],
            $values
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();

        $this->container['response']
            ->expects($responseMethod === 'redirect' ? $this->once() : $this->never())
            ->method('redirect');

        $this->container['response']
            ->expects($responseMethod === 'html' ? $this->once() : $this->never())
            ->method('html');
    }

    private function createProjects(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member']));
        $this->assertEquals(3, $userModel->create(['username' => 'outsider']));

        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A1']));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'member',
        ];
    }

    private function restrictAssigneeForCustomRole(): void
    {
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);

        $this->assertEquals(1, $projectRoleModel->create(1, 'Restricted'));
        $this->assertTrue($projectUserRoleModel->changeUserRole(1, 2, 'Restricted'));
        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE));
    }

    private function blockFirstColumnForCustomRole(): void
    {
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);

        $this->assertEquals(1, $projectRoleModel->create(1, 'Creator'));
        $this->assertTrue($projectUserRoleModel->changeUserRole(1, 2, 'Creator'));
        $this->assertEquals(1, $columnRestrictionModel->create(1, 1, 1, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));
    }
}
