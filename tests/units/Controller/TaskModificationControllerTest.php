<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskModificationController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\CategoryModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskModificationControllerTest extends Base
{
    public function testUpdateIgnoresFieldsOutsideTheForm(): void
    {
        $this->createProjects();
        $this->buildRequest([
            'title'          => 'Changed',
            'column_id'      => 6,
            'swimlane_id'    => 2,
            'position'       => 10,
            'is_active'      => 0,
            'creator_id'     => 3,
            'date_completed' => 123,
            'project_id'     => 2,
        ], 'redirect');

        $controller = new TaskModificationController($this->container);
        $controller->update();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals('Changed', $task['title']);
        $this->assertEquals(1, $task['project_id']);
        $this->assertEquals(1, $task['column_id']);
        $this->assertEquals(1, $task['swimlane_id']);
        $this->assertEquals(1, $task['position']);
        $this->assertEquals(1, $task['is_active']);
        $this->assertEquals(0, $task['creator_id']);
        $this->assertEmpty($task['date_completed']);
    }

    public function testUpdateWithCategoryFromAnotherProject(): void
    {
        $this->createProjects();
        $this->buildRequest(['title' => 'Changed', 'category_id' => 2], 'html');

        $controller = new TaskModificationController($this->container);
        $controller->update();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals('Task A1', $task['title']);
        $this->assertEquals(0, $task['category_id']);
    }

    public function testUpdateWithCategoryFromSameProject(): void
    {
        $this->createProjects();
        $this->buildRequest(['title' => 'Changed', 'category_id' => 1], 'redirect');

        $controller = new TaskModificationController($this->container);
        $controller->update();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(1, $task['category_id']);
    }

    public function testUpdateWithUnassignableOwner(): void
    {
        $this->createProjects();
        $this->buildRequest(['title' => 'Changed', 'owner_id' => 3], 'html');

        $controller = new TaskModificationController($this->container);
        $controller->update();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals('Task A1', $task['title']);
        $this->assertEquals(0, $task['owner_id']);
    }

    public function testUpdateWithAssignableOwner(): void
    {
        $this->createProjects();
        $this->buildRequest(['title' => 'Changed', 'owner_id' => 2], 'redirect');

        $controller = new TaskModificationController($this->container);
        $controller->update();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['owner_id']);
    }

    public function testUpdateWithTaskCreationRestriction(): void
    {
        $this->createProjects();
        $this->restrictTaskCreationForCustomRole();
        $this->buildRequest(['title' => 'Changed'], 'redirect');

        $controller = new TaskModificationController($this->container);
        $controller->update();

        $this->assertEquals('Changed', $this->container['taskFinderModel']->getById(1)['title']);
    }

    public function testUpdateCannotEnableRecurrenceWithTaskCreationRestriction(): void
    {
        $this->createProjects();
        $this->restrictTaskCreationForCustomRole();
        $this->buildRequest([
            'title'              => 'Changed',
            'recurrence_status'  => TaskModel::RECURRING_STATUS_PENDING,
            'recurrence_trigger' => TaskModel::RECURRING_TRIGGER_CLOSE,
        ], 'none');

        $controller = new TaskModificationController($this->container);

        try {
            $controller->update();
            $this->fail('A custom role without task creation must not be able to enable a recurrence');
        } catch (AccessForbiddenException) {
            $task = $this->container['taskFinderModel']->getById(1);
            $this->assertEquals('Task A1', $task['title']);
            $this->assertEquals(TaskModel::RECURRING_STATUS_NONE, $task['recurrence_status']);
        }
    }

    private function buildRequest(array $values, string $responseMethod): void
    {
        $values['csrf_token'] = $this->container['token']->getCSRFToken();

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['task_id' => 1],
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
        $categoryModel = new CategoryModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member']));
        $this->assertEquals(3, $userModel->create(['username' => 'outsider']));

        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $categoryModel->create(['project_id' => 1, 'name' => 'Category A']));
        $this->assertEquals(2, $categoryModel->create(['project_id' => 2, 'name' => 'Category B']));

        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A1']));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'member',
        ];
    }

    private function restrictTaskCreationForCustomRole(): void
    {
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);

        $this->assertEquals(1, $projectRoleModel->create(1, 'Restricted'));
        $this->assertTrue($projectUserRoleModel->changeUserRole(1, 2, 'Restricted'));
        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_CREATION));
    }
}
