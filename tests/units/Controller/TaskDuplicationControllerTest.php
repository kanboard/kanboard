<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskDuplicationController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Core\Template;
use Kanboard\Model\ColumnMoveRestrictionModel;
use Kanboard\Model\ColumnRestrictionModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

class TaskDuplicationControllerTest extends Base
{
    public function testCopyToProjectWhereUserIsMember(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER);
        $this->buildRequest(5, true);

        $controller = new TaskDuplicationController($this->container);
        $controller->copy();

        $this->assertEquals(1, $this->container['taskFinderModel']->countByProjectId(2));
    }

    public function testCopyToProjectWhereUserIsViewer(): void
    {
        $this->createProjects(Role::PROJECT_VIEWER);
        $this->buildRequest(5, false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->copy();
            $this->fail('A project viewer must not be able to copy a task into the project');
        } catch (AccessForbiddenException) {
            $this->assertEquals(0, $this->container['taskFinderModel']->countByProjectId(2));
        }
    }

    public function testMoveToProjectWhereUserIsViewer(): void
    {
        $this->createProjects(Role::PROJECT_VIEWER);
        $this->buildRequest(5, false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->move();
            $this->fail('A project viewer must not be able to move a task into the project');
        } catch (AccessForbiddenException) {
            $this->assertEquals(1, $this->container['taskFinderModel']->getProjectId(1));
        }
    }

    public function testMoveToProjectWithTaskCreationRestriction(): void
    {
        $this->createProjects('Custom Role');
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(2, 1, ProjectRoleRestrictionModel::RULE_TASK_CREATION));
        $this->buildRequest(5, false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->move();
            $this->fail('A custom role without task creation must not be able to move a task into the project');
        } catch (AccessForbiddenException) {
            $this->assertEquals(1, $this->container['taskFinderModel']->getProjectId(1));
        }
    }

    public function testMoveToProjectWithSourceCustomRole(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER, 'Custom Role');
        $this->buildRequest(5, true);

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $this->assertEquals(2, $this->container['taskFinderModel']->getProjectId(1));
    }

    public function testMemberCannotMoveAnotherUsersTaskToProjectTheyManage(): void
    {
        $this->createProjects(Role::PROJECT_MANAGER, creatorId: 1);
        $this->assertMoveForbidden();
    }

    public function testMemberCanMoveOwnTaskToProjectTheyManage(): void
    {
        $this->createProjects(Role::PROJECT_MANAGER, creatorId: 2);
        $this->buildRequest(5, true);

        (new TaskDuplicationController($this->container))->move();

        $this->assertEquals(2, $this->container['taskFinderModel']->getProjectId(1));
    }

    public function testManagerCanMoveAnotherUsersTaskToProjectWhereTheyAreAMember(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER, Role::PROJECT_MANAGER, creatorId: 1);
        $this->buildRequest(5, true);

        (new TaskDuplicationController($this->container))->move();

        $this->assertEquals(2, $this->container['taskFinderModel']->getProjectId(1));
    }

    #[DataProvider('sourceRestrictions')]
    public function testMoveCannotGrantPermissionDeniedInSourceProject(string $rule): void
    {
        // The creator would be allowed to remove the task in the destination.
        $this->createProjects(Role::PROJECT_MEMBER, 'Custom Role', creatorId: 2, ownerId: 1);
        $this->assertEquals(1, $this->container['projectRoleRestrictionModel']->create(1, 1, $rule));
        $this->assertMoveForbidden();
    }

    public static function sourceRestrictions(): array
    {
        return [
            'removal' => [ProjectRoleRestrictionModel::RULE_TASK_SUPPRESSION],
            'update' => [ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED],
            'assignee' => [ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE],
            'status' => [ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE],
        ];
    }

    #[TestWith([2], 'self')]
    #[TestWith([3], 'another user')]
    #[TestWith([0], 'unassigned')]
    public function testMoveIgnoresSubmittedAssigneeWhenUserCannotUpdateTask(int $ownerId): void
    {
        $this->createProjects('Custom Role', 'Custom Role', ownerId: 1);
        $this->restrictBothProjects(ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED);
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(1, 1, Role::PROJECT_MEMBER));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(2, 1, Role::PROJECT_MEMBER));
        $this->addAssignableUser();
        $this->buildRequest(5, true, $ownerId);

        (new TaskDuplicationController($this->container))->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(1, $task['owner_id']);
    }

    #[TestWith([4], 'another category')]
    #[TestWith([0], 'no category')]
    public function testMoveIgnoresSubmittedCategoryWhenUserCannotUpdateTask(int $categoryId): void
    {
        $this->createProjects('Custom Role', 'Custom Role', ownerId: 1);
        $this->restrictBothProjects(ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED);
        $this->createCategories();
        $this->buildRequest(5, true, categoryId: $categoryId);

        (new TaskDuplicationController($this->container))->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(3, $task['category_id']);
    }

    public function testMoveChangesCategoryWhenUserCanUpdateTask(): void
    {
        $this->createProjects('Custom Role', 'Custom Role', ownerId: 2);
        $this->restrictBothProjects(ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED);
        $this->createCategories();
        $this->buildRequest(5, true, 2, 4);

        (new TaskDuplicationController($this->container))->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(4, $task['category_id']);
    }

    public function testMoveCannotGrantStatusPermissionInAnotherDestinationColumn(): void
    {
        $this->createProjects('Custom Role', 'Custom Role');
        $this->restrictBothProjects(ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE);
        $this->assertEquals(1, $this->container['columnRestrictionModel']->create(2, 2, 6, ColumnRestrictionModel::RULE_ALLOW_TASK_OPEN_CLOSE));

        // Column 5 blocks status changes, but column 6 allows them.
        $this->assertMoveForbidden();
    }

    public function testMoveAllowedWhenAnotherSourceColumnPermitsStatusChanges(): void
    {
        $this->createProjects('Custom Role', 'Custom Role');
        $this->assertEquals(1, $this->container['columnRestrictionModel']->create(1, 1, 1, ColumnRestrictionModel::RULE_BLOCK_TASK_OPEN_CLOSE));
        $this->assertTrue($this->container['taskStatusModel']->close(1));
        $this->buildRequest(5, true);

        (new TaskDuplicationController($this->container))->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(0, $task['is_active']);
    }

    public function testMoveToProjectWithSourceTaskMoveRestriction(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER, 'Custom Role');
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_MOVE));
        $this->buildRequest(5, false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->move();
            $this->fail('A custom role without task move must not be able to move a task out of the project');
        } catch (AccessForbiddenException) {
            $this->assertEquals(1, $this->container['taskFinderModel']->getProjectId(1));
        }
    }

    public function testMoveToProjectWithSourceColumnMoveRestriction(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER, 'Custom Role');
        $columnMoveRestrictionModel = new ColumnMoveRestrictionModel($this->container);
        $this->assertEquals(1, $columnMoveRestrictionModel->create(1, 1, 1, 2));
        $this->buildRequest(5, false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->move();
            $this->fail('A custom role limited to moves between columns must not be able to move a task out of the project');
        } catch (AccessForbiddenException) {
            $this->assertEquals(1, $this->container['taskFinderModel']->getProjectId(1));
        }
    }

    public function testMoveFormWithSourceTaskMoveRestriction(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER, 'Custom Role');
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_MOVE));
        $this->buildDestinationRequest(false);

        $controller = new TaskDuplicationController($this->container);

        $this->expectException(AccessForbiddenException::class);
        $controller->move();
    }

    public function testMoveChangesAssigneeWithoutRestriction(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER);
        $this->addAssignableUser();
        $this->buildRequest(5, true, 3);

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(3, $task['owner_id']);
    }

    public function testMoveIgnoresAssigneeWithAssigneeRestrictionInBothProjects(): void
    {
        $this->createProjects('Custom Role', 'Custom Role');
        $this->restrictBothProjects(ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE);
        $this->addAssignableUser();
        $this->buildRequest(5, true, 3);

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(0, $task['owner_id']);
    }

    public function testMoveIgnoresAssigneeWithDestinationAssigneeRestriction(): void
    {
        $this->createProjects('Custom Role');
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(2, 1, ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE));
        $this->addAssignableUser();
        $this->buildRequest(5, true, 3);

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(0, $task['owner_id']);
    }

    public function testMoveReopensClosedTaskWithoutRestriction(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER);
        $this->assertTrue($this->container['taskStatusModel']->close(1));
        $this->buildRequest(5, true);

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(1, $task['is_active']);
    }

    public function testMoveKeepsClosedTaskClosedWithStatusRestrictionInBothProjects(): void
    {
        $this->createProjects('Custom Role', 'Custom Role');
        $this->restrictBothProjects(ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE);
        $this->assertTrue($this->container['taskStatusModel']->close(1));
        $this->buildRequest(5, true);

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(0, $task['is_active']);
    }

    public function testMoveKeepsClosedTaskClosedWithDestinationStatusRestriction(): void
    {
        $this->createProjects('Custom Role');
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(2, 1, ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE));
        $this->assertTrue($this->container['taskStatusModel']->close(1));
        $this->buildRequest(5, true);

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(0, $task['is_active']);
    }

    public function testMoveKeepsClosedTaskClosedWithStatusRestrictionOnColumnMatchedByTitle(): void
    {
        $this->createProjects('Custom Role');
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $this->assertEquals(1, $columnRestrictionModel->create(2, 1, 5, ColumnRestrictionModel::RULE_BLOCK_TASK_OPEN_CLOSE));
        $this->assertTrue($this->container['taskStatusModel']->close(1));

        // Column 1 is "Backlog" in the source project, the task lands in "Backlog" (column 5) of the destination
        $this->buildRequest(1, true);

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals(5, $task['column_id']);
        $this->assertEquals(0, $task['is_active']);
    }

    public function testCopyIgnoresAssigneeWithAssigneeRestriction(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER, 'Custom Role');
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE));
        $this->addAssignableUser();
        $this->buildRequest(5, true, 3);

        $controller = new TaskDuplicationController($this->container);
        $controller->copy();

        $task = $this->container['taskFinderModel']->getById(2);
        $this->assertEquals(2, $task['project_id']);
        $this->assertEquals(0, $task['owner_id']);
    }

    public function testCopyCanSetAssigneeWhenUserCannotUpdateOriginalTask(): void
    {
        $this->createProjects('Custom Role', 'Custom Role', ownerId: 1);
        $this->restrictBothProjects(ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED);
        $this->addAssignableUser();
        $this->buildRequest(5, true, 3);

        (new TaskDuplicationController($this->container))->copy();

        $this->assertEquals(1, $this->container['taskFinderModel']->getById(1)['owner_id']);
        $this->assertEquals(3, $this->container['taskFinderModel']->getById(2)['owner_id']);
    }

    public function testCopyCanSetCategoryWhenUserCannotUpdateOriginalTask(): void
    {
        $this->createProjects('Custom Role', 'Custom Role', ownerId: 1);
        $this->restrictBothProjects(ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED);
        $this->createCategories();
        $this->buildRequest(5, true, categoryId: 4);

        (new TaskDuplicationController($this->container))->copy();

        $this->assertEquals(1, $this->container['taskFinderModel']->getById(1)['category_id']);
        $this->assertEquals(4, $this->container['taskFinderModel']->getById(2)['category_id']);
    }

    public function testMoveFormShowsAssigneeWithoutRestriction(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER);
        $this->buildDestinationRequest();
        $params = $this->captureTemplateParams();

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $this->assertTrue($params['task_duplication/move']['can_change_assignee']);
    }

    public function testMoveFormExcludesPersonalProjectForAnotherUsersTask(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER, creatorId: 1);
        $this->assertEquals(3, $this->container['projectModel']->create(['name' => 'Personal', 'is_private' => 1], 2, true));
        $this->buildDestinationRequest();
        $params = $this->captureTemplateParams();

        (new TaskDuplicationController($this->container))->move();

        $this->assertSame([2 => 'Destination'], $params['task_duplication/move']['projects_list']);
    }

    public function testMoveFormExcludesProjectWhenAnyColumnGrantsStatusPermission(): void
    {
        $this->createProjects('Custom Role', 'Custom Role');
        $this->assertNotFalse($this->container['projectRoleRestrictionModel']->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE));
        $this->assertEquals(1, $this->container['columnRestrictionModel']->create(2, 2, 6, ColumnRestrictionModel::RULE_BLOCK_TASK_OPEN_CLOSE));
        $this->buildDestinationRequest();
        $params = $this->captureTemplateParams();

        (new TaskDuplicationController($this->container))->move();

        $this->assertSame([], $params['task_duplication/move']['projects_list']);
        $this->assertSame([], $params['task_duplication/move']['columns_list']);
    }

    #[TestWith(['move', false])]
    #[TestWith(['copy', true])]
    public function testAssigneeFieldWhenUserCannotUpdateTask(string $action, bool $visible): void
    {
        $this->createProjects('Custom Role', 'Custom Role', ownerId: 1);
        $this->restrictBothProjects(ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED);
        $this->buildDestinationRequest();
        $params = $this->captureTemplateParams();

        (new TaskDuplicationController($this->container))->$action();

        $this->assertSame([2 => 'Destination'], $params['task_duplication/'.$action]['projects_list']);
        $this->assertSame($visible, $params['task_duplication/'.$action]['can_change_assignee']);
    }

    #[TestWith(['move', 1, false], 'move a task assigned to someone else')]
    #[TestWith(['move', 2, true], 'move a task assigned to the user')]
    #[TestWith(['copy', 1, true], 'copy a task assigned to someone else')]
    public function testCategoryFieldFollowsTaskUpdatePermission(string $action, int $ownerId, bool $visible): void
    {
        $this->createProjects('Custom Role', 'Custom Role', ownerId: $ownerId);
        $this->restrictBothProjects(ProjectRoleRestrictionModel::RULE_TASK_UPDATE_ASSIGNED);
        $this->buildDestinationRequest();
        $html = '';
        $this->container['response']->method('html')->willReturnCallback(function ($content) use (&$html): void {
            $html = $content;
        });

        (new TaskDuplicationController($this->container))->$action();

        $this->assertStringContainsString('name="column_id"', $html);
        $this->assertSame($visible, str_contains($html, 'name="category_id"'));
    }

    public function testMoveFormHidesAssigneeWithDestinationAssigneeRestriction(): void
    {
        $this->createProjects('Custom Role');
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(2, 1, ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE));
        $this->buildDestinationRequest();
        $params = $this->captureTemplateParams();

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $this->assertFalse($params['task_duplication/move']['can_change_assignee']);
    }

    public function testCopyFormHidesAssigneeWithSourceAssigneeRestriction(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER, 'Custom Role');
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE));
        $this->buildDestinationRequest();
        $params = $this->captureTemplateParams();

        $controller = new TaskDuplicationController($this->container);
        $controller->copy();

        $this->assertSame([2 => 'Destination'], $params['task_duplication/copy']['projects_list']);
        $this->assertFalse($params['task_duplication/copy']['can_change_assignee']);
    }

    public function testCopyWithColumnRestrictionOnColumnMatchedByTitle(): void
    {
        $this->createProjects('Custom Role');
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $this->assertEquals(1, $columnRestrictionModel->create(2, 1, 5, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));

        // Column 1 is "Backlog" in the source project, the task lands in "Backlog" (column 5) of the destination
        $this->buildRequest(1, false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->copy();
            $this->fail('The column restriction of the destination column must be applied');
        } catch (AccessForbiddenException) {
            $this->assertEquals(0, $this->container['taskFinderModel']->countByProjectId(2));
        }
    }

    public function testDestinationListExcludesProjectsWhereUserIsViewer(): void
    {
        $this->createProjects(Role::PROJECT_MEMBER);
        $this->assertEquals(3, $this->container['projectModel']->create(['name' => 'Read only']));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(3, 2, Role::PROJECT_VIEWER));
        $this->buildDestinationRequest();
        $params = $this->captureTemplateParams();

        $controller = new TaskDuplicationController($this->container);
        $controller->copy();

        $this->assertSame([2 => 'Destination'], $params['task_duplication/copy']['projects_list']);
    }

    public function testDestinationListExcludesProjectsWithoutAllowedColumn(): void
    {
        $this->createProjects('Custom Role');
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(2, 1, ProjectRoleRestrictionModel::RULE_TASK_CREATION));
        $this->buildDestinationRequest();
        $params = $this->captureTemplateParams();

        $controller = new TaskDuplicationController($this->container);
        $controller->move();

        $this->assertSame([], $params['task_duplication/move']['projects_list']);
    }

    public function testDestinationColumnsExcludeColumnsWithTaskCreationBlocked(): void
    {
        $this->createProjects('Custom Role');
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $this->assertEquals(1, $columnRestrictionModel->create(2, 1, 5, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));
        $this->buildDestinationRequest();
        $params = $this->captureTemplateParams();

        $controller = new TaskDuplicationController($this->container);
        $controller->copy();

        $this->assertSame([2 => 'Destination'], $params['task_duplication/copy']['projects_list']);
        $this->assertSame([6, 7, 8], array_keys($params['task_duplication/copy']['columns_list']));
    }

    public function testDuplicateAsMember(): void
    {
        $this->createProject(Role::PROJECT_MEMBER);
        $this->buildDuplicateRequest(true);

        $controller = new TaskDuplicationController($this->container);
        $controller->duplicate();

        $this->assertEquals(2, $this->container['taskFinderModel']->countByProjectId(1));
    }

    public function testDuplicateWithTaskCreationRestriction(): void
    {
        $this->createProject('Custom Role');
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_CREATION));
        $this->buildDuplicateRequest(false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->duplicate();
            $this->fail('A custom role without task creation must not be able to duplicate a task');
        } catch (AccessForbiddenException) {
            $this->assertEquals(1, $this->container['taskFinderModel']->countByProjectId(1));
        }
    }

    public function testDuplicateWithColumnRestriction(): void
    {
        $this->createProject('Custom Role');
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $this->assertEquals(1, $columnRestrictionModel->create(1, 1, 1, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));
        $this->buildDuplicateRequest(false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->duplicate();
            $this->fail('The column restriction must be applied when duplicating a task');
        } catch (AccessForbiddenException) {
            $this->assertEquals(1, $this->container['taskFinderModel']->countByProjectId(1));
        }
    }

    public function testDuplicateRecurringTaskWhenFirstColumnIsBlocked(): void
    {
        $this->createProject('Custom Role');
        $this->moveTaskToSecondColumn(TaskModel::RECURRING_STATUS_PENDING);
        $this->blockTaskCreationInColumn(1, 1);
        $this->buildDuplicateRequest(false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->duplicate();
            $this->fail('Recurring tasks are created in the first column, so its restrictions must be applied');
        } catch (AccessForbiddenException) {
            $this->assertEquals(1, $this->container['taskFinderModel']->countByProjectId(1));
        }
    }

    public function testDuplicateRecurringTaskWhenFirstColumnIsAllowed(): void
    {
        $this->createProject('Custom Role');
        $this->moveTaskToSecondColumn(TaskModel::RECURRING_STATUS_PENDING);
        $this->blockTaskCreationInColumn(1, 3);
        $this->buildDuplicateRequest(true);

        $controller = new TaskDuplicationController($this->container);
        $controller->duplicate();

        $this->assertEquals(2, $this->container['taskFinderModel']->countByProjectId(1));
    }

    public function testDuplicateTaskWithoutRecurrenceWhenFirstColumnIsBlocked(): void
    {
        $this->createProject('Custom Role');
        $this->moveTaskToSecondColumn(TaskModel::RECURRING_STATUS_NONE);
        $this->blockTaskCreationInColumn(1, 1);
        $this->buildDuplicateRequest(true);

        $controller = new TaskDuplicationController($this->container);
        $controller->duplicate();

        $this->assertEquals(2, $this->container['taskFinderModel']->countByProjectId(1));
    }

    public function testCopyRecurringTaskWhenFirstColumnIsBlocked(): void
    {
        $this->createProjects('Custom Role');
        $this->moveTaskToSecondColumn(TaskModel::RECURRING_STATUS_PENDING);
        $this->blockTaskCreationInColumn(2, 5);
        $this->buildRequest(6, false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->copy();
            $this->fail('Recurring tasks are created in the first column, so its restrictions must be applied');
        } catch (AccessForbiddenException) {
            $this->assertEquals(0, $this->container['taskFinderModel']->countByProjectId(2));
        }
    }

    public function testCopyTaskWithoutRecurrenceWhenFirstColumnIsBlocked(): void
    {
        $this->createProjects('Custom Role');
        $this->moveTaskToSecondColumn(TaskModel::RECURRING_STATUS_NONE);
        $this->blockTaskCreationInColumn(2, 5);
        $this->buildRequest(6, true);

        $controller = new TaskDuplicationController($this->container);
        $controller->copy();

        $this->assertEquals(1, $this->container['taskFinderModel']->countByProjectId(2));
    }

    public function testMoveRecurringTaskWhenFirstColumnIsBlocked(): void
    {
        $this->createProjects('Custom Role');
        $this->moveTaskToSecondColumn(TaskModel::RECURRING_STATUS_PENDING);
        $this->blockTaskCreationInColumn(2, 5);
        $this->buildRequest(6, false);

        $controller = new TaskDuplicationController($this->container);

        try {
            $controller->move();
            $this->fail('Recurring tasks are created in the first column, so its restrictions must be applied');
        } catch (AccessForbiddenException) {
            $this->assertEquals(1, $this->container['taskFinderModel']->getProjectId(1));
        }
    }

    public function testDestinationListExcludesProjectsWithFirstColumnBlockedForRecurringTask(): void
    {
        $this->createProjects('Custom Role');
        $this->moveTaskToSecondColumn(TaskModel::RECURRING_STATUS_PENDING);
        $this->blockTaskCreationInColumn(2, 5);
        $this->buildDestinationRequest();
        $params = $this->captureTemplateParams();

        $controller = new TaskDuplicationController($this->container);
        $controller->copy();

        $this->assertSame([], $params['task_duplication/copy']['projects_list']);
    }

    private function moveTaskToSecondColumn(int $recurrenceStatus): void
    {
        $this->assertTrue($this->container['db']->table(TaskModel::TABLE)->eq('id', 1)->update([
            'column_id' => 2,
            'recurrence_status' => $recurrenceStatus,
            'recurrence_trigger' => TaskModel::RECURRING_TRIGGER_CLOSE,
        ]));
    }

    private function blockTaskCreationInColumn(int $projectId, int $columnId): void
    {
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $this->assertEquals(1, $columnRestrictionModel->create($projectId, 1, $columnId, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));
    }

    private function buildDuplicateRequest(bool $expectRedirect): void
    {
        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'GET'],
            [
                'task_id' => 1,
                'confirmation' => 'yes',
                'csrf_token' => $this->container['token']->getCSRFToken(),
            ]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();

        $this->container['response']
            ->expects($expectRedirect ? $this->once() : $this->never())
            ->method('redirect');

        $this->container['response']
            ->expects($this->never())
            ->method('html');
    }

    private function createProject($role): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project']));

        if ($role === 'Custom Role') {
            $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        }

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, $role));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task']));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'user',
        ];
    }

    private function buildDestinationRequest(bool $expectHtml = true): void
    {
        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'GET'],
            ['task_id' => 1, 'project_id' => 1]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();

        $this->container['response']->expects($this->never())->method('redirect');
        $this->container['response']->expects($expectHtml ? $this->once() : $this->never())->method('html');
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

    private function addAssignableUser(): void
    {
        $this->assertEquals(3, $this->container['userModel']->create(['username' => 'other']));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(1, 3, Role::PROJECT_MEMBER));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(2, 3, Role::PROJECT_MEMBER));
    }

    /**
     * Create categories 1 and 2 in the source project and 3 and 4 in the destination, with the same names.
     */
    private function createCategories(): void
    {
        foreach ([1, 2] as $projectId) {
            foreach (['Bug', 'Feature'] as $name) {
                $this->assertNotFalse($this->container['categoryModel']->create(['name' => $name, 'project_id' => $projectId]));
            }
        }

        $this->assertTrue($this->container['db']->table(TaskModel::TABLE)->eq('id', 1)->update(['category_id' => 1]));
    }

    private function assertMoveForbidden(): void
    {
        $before = $this->container['taskFinderModel']->getById(1);
        $this->buildRequest(5, false);

        try {
            (new TaskDuplicationController($this->container))->move();
            $this->fail('The move must not grant additional permissions');
        } catch (AccessForbiddenException) {
            $this->assertSame($before, $this->container['taskFinderModel']->getById(1));
        }
    }

    private function restrictBothProjects(string $rule): void
    {
        $this->assertEquals(1, $this->container['projectRoleRestrictionModel']->create(1, 1, $rule));
        $this->assertEquals(2, $this->container['projectRoleRestrictionModel']->create(2, 2, $rule));
    }

    private function buildRequest(int $columnId, bool $expectRedirect, int $ownerId = 0, int $categoryId = 0): void
    {
        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['task_id' => 1, 'project_id' => 1],
            [
                'id' => 1,
                'project_id' => 2,
                'swimlane_id' => 2,
                'column_id' => $columnId,
                'category_id' => $categoryId,
                'owner_id' => $ownerId,
                'csrf_token' => $this->container['token']->getCSRFToken(),
            ]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();

        $this->container['response']
            ->expects($expectRedirect ? $this->once() : $this->never())
            ->method('redirect');

        $this->container['response']
            ->expects($this->never())
            ->method('html');
    }

    private function createProjects($destinationRole, $sourceRole = Role::PROJECT_MEMBER, int $creatorId = 0, int $ownerId = 0): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Source']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Destination']));
        if ($sourceRole === 'Custom Role') {
            $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        }

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, $sourceRole));

        if ($destinationRole === 'Custom Role') {
            $this->assertNotFalse($projectRoleModel->create(2, 'Custom Role'));
        }

        $this->assertTrue($projectUserRoleModel->addUser(2, 2, $destinationRole));
        $this->assertEquals(1, $taskCreationModel->create([
            'project_id' => 1,
            'title' => 'Task',
            'creator_id' => $creatorId,
            'owner_id' => $ownerId,
        ]));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'user',
        ];
    }
}
