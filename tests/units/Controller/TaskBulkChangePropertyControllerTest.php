<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskBulkChangePropertyController;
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
use Kanboard\Model\TaskLinkModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;
use PHPUnit\Framework\Attributes\DataProvider;

class TaskBulkChangePropertyControllerTest extends Base
{
    public function testChangeAssigneeWithAssigneeRestriction(): void
    {
        $this->createProjectWithCustomRole(ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE);
        $this->buildRequest([
            'task_ids'        => '2',
            'change_assignee' => 1,
            'owner_id'        => 3,
        ]);

        try {
            (new TaskBulkChangePropertyController($this->container))->save();
            $this->fail('A custom role without assignee change permission must not be able to change the assignee');
        } catch (AccessForbiddenException) {
            $this->assertEquals(2, $this->container['taskFinderModel']->getById(2)['owner_id']);
        }
    }

    public function testKeepSameAssigneeWithAssigneeRestriction(): void
    {
        $this->createProjectWithCustomRole(ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE);
        $this->buildRequest([
            'task_ids'        => '2',
            'change_assignee' => 1,
            'owner_id'        => 2,
            'change_color'    => 1,
            'color_id'        => 'red',
        ], 'redirect');

        (new TaskBulkChangePropertyController($this->container))->save();

        $task = $this->container['taskFinderModel']->getById(2);
        $this->assertEquals(2, $task['owner_id']);
        $this->assertEquals('red', $task['color_id']);
    }

    public function testUpdateTaskAssignedToSomeoneElseWithUpdateRestriction(): void
    {
        $this->createProjectWithCustomRole(ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED);
        $this->buildRequest([
            'task_ids'        => '1',
            'change_priority' => 1,
            'priority'        => 3,
        ]);

        try {
            (new TaskBulkChangePropertyController($this->container))->save();
            $this->fail('A custom role limited to assigned tasks must not be able to update tasks assigned to someone else');
        } catch (AccessForbiddenException) {
            $this->assertEquals(0, $this->container['taskFinderModel']->getById(1)['priority']);
        }
    }

    public function testUpdateOwnTaskWithUpdateRestriction(): void
    {
        $this->createProjectWithCustomRole(ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED);
        $this->buildRequest([
            'task_ids'        => '2',
            'change_priority' => 1,
            'priority'        => 3,
        ], 'redirect');

        (new TaskBulkChangePropertyController($this->container))->save();

        $this->assertEquals(3, $this->container['taskFinderModel']->getById(2)['priority']);
    }

    public function testNoPartialUpdateWhenOneTaskIsForbidden(): void
    {
        $this->createProjectWithCustomRole(ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED);
        $this->buildRequest([
            'task_ids'     => '2,1',
            'change_color' => 1,
            'color_id'     => 'red',
        ]);

        try {
            (new TaskBulkChangePropertyController($this->container))->save();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
            $this->assertNotEquals('red', $this->container['taskFinderModel']->getById(2)['color_id']);
            $this->assertNotEquals('red', $this->container['taskFinderModel']->getById(1)['color_id']);
        }
    }

    public function testNoPartialUpdateWhenOneTaskBelongsToAnotherProject(): void
    {
        $this->createProjects();
        $this->buildRequest([
            'task_ids'     => '1,3',
            'change_color' => 1,
            'color_id'     => 'red',
        ]);

        try {
            (new TaskBulkChangePropertyController($this->container))->save();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
            $this->assertNotEquals('red', $this->container['taskFinderModel']->getById(1)['color_id']);
            $this->assertNotEquals('red', $this->container['taskFinderModel']->getById(3)['color_id']);
        }
    }

    public function testAddInternalLinkToTaskInSameProject(): void
    {
        $this->createProjects();
        $this->buildRequest([
            'task_ids'            => '1',
            'change_internallink' => 1,
            'opposite_task_id'    => 2,
            'link_id'             => 1,
        ], 'redirect');

        $controller = new TaskBulkChangePropertyController($this->container);
        $controller->save();

        $taskLinkModel = new TaskLinkModel($this->container);
        $links = $taskLinkModel->getAll(1);
        $this->assertCount(1, $links);
        $this->assertEquals(2, $links[0]['task_id']);
    }

    public function testAddInternalLinkToTaskInInaccessibleProject(): void
    {
        $this->createProjects();
        $this->buildRequest([
            'task_ids'            => '1',
            'change_internallink' => 1,
            'opposite_task_id'    => 3,
            'link_id'             => 1,
            'change_color'        => 1,
            'color_id'            => 'red',
        ]);

        $controller = new TaskBulkChangePropertyController($this->container);

        try {
            $controller->save();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
        }

        $taskLinkModel = new TaskLinkModel($this->container);
        $this->assertEmpty($taskLinkModel->getAll(1));
        $this->assertEmpty($taskLinkModel->getAll(3));

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertNotEquals('red', $task['color_id']);
    }

    public function testAddInternalLinkToTaskInReadOnlyProject(): void
    {
        $this->createProjects();
        $this->assertTrue((new ProjectUserRoleModel($this->container))->addUser(2, 2, Role::PROJECT_VIEWER));
        $this->buildRequest([
            'task_ids'            => '1',
            'change_internallink' => 1,
            'opposite_task_id'    => 3,
            'link_id'             => 1,
        ]);

        try {
            (new TaskBulkChangePropertyController($this->container))->save();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
            $this->assertEmpty((new TaskLinkModel($this->container))->getAll(3));
        }
    }

    public function testAddInternalLinkToTaskInAnotherProjectAsMember(): void
    {
        $this->createProjects();
        $this->assertTrue((new ProjectUserRoleModel($this->container))->addUser(2, 2, Role::PROJECT_MEMBER));
        $this->buildRequest([
            'task_ids'            => '1',
            'change_internallink' => 1,
            'opposite_task_id'    => 3,
            'link_id'             => 1,
        ], 'redirect');

        (new TaskBulkChangePropertyController($this->container))->save();

        $this->assertCount(1, (new TaskLinkModel($this->container))->getAll(3));
    }

    #[DataProvider('oppositeProjectRoleProvider')]
    public function testRemoveInternalLinksOnlyWithMemberRoleInOppositeProject(?string $role, int $expectedLinks): void
    {
        $this->createProjects();

        if ($role !== null) {
            $this->assertTrue((new ProjectUserRoleModel($this->container))->addUser(2, 2, $role));
        }

        $taskLinkModel = new TaskLinkModel($this->container);
        $this->assertNotFalse($taskLinkModel->create(1, 2, 1));
        $this->assertNotFalse($taskLinkModel->create(1, 3, 1));

        $this->buildRequest(['task_ids' => '1', 'change_internallink_remove' => 1], 'redirect');
        (new TaskBulkChangePropertyController($this->container))->save();

        $this->assertCount(0, $taskLinkModel->getAll(2));
        $this->assertCount($expectedLinks, $taskLinkModel->getAll(1));
        $this->assertCount($expectedLinks, $taskLinkModel->getAll(3));
    }

    public static function oppositeProjectRoleProvider(): array
    {
        return [
            'member' => [Role::PROJECT_MEMBER, 0],
            'viewer' => [Role::PROJECT_VIEWER, 1],
            'no role' => [null, 1],
        ];
    }

    public function testAddInternalLinkToNonExistentTask(): void
    {
        $this->createProjects();
        $this->buildRequest([
            'task_ids'            => '1',
            'change_internallink' => 1,
            'opposite_task_id'    => 999,
            'link_id'             => 1,
        ]);

        $controller = new TaskBulkChangePropertyController($this->container);

        $this->expectException(AccessForbiddenException::class);
        $controller->save();
    }

    public function testChangeAssigneeToUserWithoutProjectAccess(): void
    {
        $this->createProjects();
        $userModel = new UserModel($this->container);
        $this->assertEquals(3, $userModel->create(['username' => 'outsider']));

        $this->buildRequest([
            'task_ids'        => '1',
            'change_assignee' => 1,
            'owner_id'        => 3,
            'change_color'    => 1,
            'color_id'        => 'red',
        ]);

        $controller = new TaskBulkChangePropertyController($this->container);

        try {
            $controller->save();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
        }

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(0, $task['owner_id']);
        $this->assertNotEquals('red', $task['color_id']);
    }

    public function testChangeCategoryFromAnotherProject(): void
    {
        $this->createProjects();
        $categoryModel = new CategoryModel($this->container);
        $this->assertEquals(1, $categoryModel->create(['project_id' => 2, 'name' => 'Category B']));

        $this->buildRequest([
            'task_ids'        => '1',
            'change_category' => 1,
            'category_id'     => 1,
        ]);

        $controller = new TaskBulkChangePropertyController($this->container);

        try {
            $controller->save();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
        }

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(0, $task['category_id']);
    }

    public function testChangeAssigneeAndCategory(): void
    {
        $this->createProjects();
        $categoryModel = new CategoryModel($this->container);
        $this->assertEquals(1, $categoryModel->create(['project_id' => 1, 'name' => 'Category A']));

        $this->buildRequest([
            'task_ids'        => '1,2',
            'change_assignee' => 1,
            'owner_id'        => 2,
            'change_category' => 1,
            'category_id'     => 1,
        ], 'redirect');

        $controller = new TaskBulkChangePropertyController($this->container);
        $controller->save();

        foreach ([1, 2] as $taskId) {
            $task = $this->container['taskFinderModel']->getById($taskId);
            $this->assertEquals(2, $task['owner_id']);
            $this->assertEquals(1, $task['category_id']);
        }
    }

    private function buildRequest(array $values, $responseMethod = null): void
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
            ->onlyMethods(['redirect'])
            ->getMock();

        $this->container['response']
            ->expects($responseMethod === 'redirect' ? $this->once() : $this->never())
            ->method('redirect');
    }

    private function createProjectWithCustomRole($rule): void
    {
        $userModel = new UserModel($this->container);
        $this->assertEquals(2, $userModel->create(['username' => 'restricted']));
        $this->assertEquals(3, $userModel->create(['username' => 'other']));

        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Project A']));
        $this->assertEquals(1, (new ProjectRoleModel($this->container))->create(1, 'Custom Role'));
        $this->assertEquals(1, (new ProjectRoleRestrictionModel($this->container))->create(1, 1, $rule));

        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, 'Custom Role'));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_MEMBER));

        $taskCreationModel = new TaskCreationModel($this->container);
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Assigned to other', 'owner_id' => 3]));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'Assigned to me', 'owner_id' => 2]));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'restricted',
        ];
    }

    private function createProjects(): void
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
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task A2']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 2, 'title' => 'Task B1']));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'member',
        ];
    }
}
