<?php

declare(strict_types=1);

namespace KanboardTests\units\Helper;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Core\User\UserSession;
use Kanboard\Helper\ProjectRoleHelper;
use Kanboard\Model\ColumnModel;
use Kanboard\Model\ColumnMoveRestrictionModel;
use Kanboard\Model\ColumnRestrictionModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectRoleRestrictionModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\TaskStatusModel;
use Kanboard\Model\UserModel;

class ProjectRoleHelperTest extends Base
{
    public function testCanCreateTaskInColumnWithProjectViewer(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertTrue($projectUserRole->addUser(1, 2, Role::PROJECT_VIEWER));

        $this->assertFalse($projectRoleHelper->canCreateTaskInColumn(1, 1));
    }

    public function testCanCreateTaskInColumnWithProjectMember(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertTrue($projectUserRole->addUser(1, 2, Role::PROJECT_MEMBER));

        $this->assertTrue($projectRoleHelper->canCreateTaskInColumn(1, 1));
    }

    public function testCanCreateTaskInColumnWithCustomProjectRole(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));

        $this->assertTrue($projectRoleHelper->canCreateTaskInColumn(1, 1));
    }

    public function testCanCreateTaskInColumnWithCustomProjectRoleAndRestrictions(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));

        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_CREATION));
        $this->assertEquals(1, $columnRestrictionModel->create(1, 1, 1, ColumnRestrictionModel::RULE_ALLOW_TASK_CREATION));

        $this->assertTrue($projectRoleHelper->canCreateTaskInColumn(1, 1));
        $this->assertFalse($projectRoleHelper->canCreateTaskInColumn(1, 2));
    }

    public function testCanCreateTaskInColumnWithoutColumnAppliesFirstColumnBlockRule(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $this->createCustomRoleMember();

        $this->assertEquals(1, $columnRestrictionModel->create(1, 1, 1, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));

        $this->assertFalse($projectRoleHelper->canCreateTaskInColumn(1, 1));
        $this->assertTrue($projectRoleHelper->canCreateTaskInColumn(1, 2));
        $this->assertFalse($projectRoleHelper->canCreateTaskInColumn(1, 0));
        $this->assertFalse($projectRoleHelper->canCreateTaskInColumn(1, '0'));
        $this->assertFalse($projectRoleHelper->canCreateTaskInColumn(1, ''));
        $this->assertFalse($projectRoleHelper->canCreateTaskInColumn(1, null));
    }

    public function testCanCreateTaskInColumnWithoutColumnUsesColumnAtFirstPosition(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $columnModel = new ColumnModel($this->container);
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $this->createCustomRoleMember();

        $this->assertTrue($columnModel->changePosition(1, 3, 1));
        $this->assertEquals(1, $columnRestrictionModel->create(1, 1, 3, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));

        $this->assertTrue($projectRoleHelper->canCreateTaskInColumn(1, 1));
        $this->assertFalse($projectRoleHelper->canCreateTaskInColumn(1, 0));
    }

    public function testCanCreateTaskInColumnWithoutColumnAppliesFirstColumnAllowRule(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $this->createCustomRoleMember();

        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_CREATION));
        $this->assertEquals(1, $columnRestrictionModel->create(1, 1, 1, ColumnRestrictionModel::RULE_ALLOW_TASK_CREATION));

        $this->assertTrue($projectRoleHelper->canCreateTaskInColumn(1, 0));
        $this->assertFalse($projectRoleHelper->canCreateTaskInColumn(1, 2));
    }

    public function testCanCreateTaskInColumnWithoutColumnWhenOnlyAnotherColumnIsBlocked(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $this->createCustomRoleMember();

        $this->assertEquals(1, $columnRestrictionModel->create(1, 1, 2, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));

        $this->assertTrue($projectRoleHelper->canCreateTaskInColumn(1, 0));
        $this->assertFalse($projectRoleHelper->canCreateTaskInColumn(1, 2));
    }

    public function testCanRemoveTaskWithCustomProjectRoleAndRestriction(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));

        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_SUPPRESSION));

        $task = $taskFinderModel->getById(1);
        $this->assertFalse($projectRoleHelper->canRemoveTask($task));
    }

    public function testCanRemoveTaskWithCustomProjectRole(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));

        $task = $taskFinderModel->getById(1);
        $this->assertTrue($projectRoleHelper->canRemoveTask($task));
    }

    public function testCanChangeAssigneeWithCustomProjectRoleAndRestriction(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));

        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_CHANGE_ASSIGNEE));

        $task = $taskFinderModel->getById(1);
        $this->assertFalse($projectRoleHelper->canChangeAssignee($task));
    }

    public function testCanChangeAssigneeWithCustomProjectRole(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));

        $task = $taskFinderModel->getById(1);
        $this->assertTrue($projectRoleHelper->canChangeAssignee($task));
    }

    public function testCanChangeTaskStatusInColumnWithProjectViewer(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertTrue($projectUserRole->addUser(1, 2, Role::PROJECT_VIEWER));

        $this->assertFalse($projectRoleHelper->canChangeTaskStatusInColumn(1, 1));
    }

    public function testCanChangeTaskStatusInColumnWithProjectMember(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertTrue($projectUserRole->addUser(1, 2, Role::PROJECT_MEMBER));

        $this->assertTrue($projectRoleHelper->canChangeTaskStatusInColumn(1, 1));
    }

    public function testCanChangeTaskStatusInColumnWithCustomProjectRole(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));

        $this->assertTrue($projectRoleHelper->canChangeTaskStatusInColumn(1, 1));
    }

    public function testCanChangeTaskStatusInColumnWithCustomProjectRoleAndRestrictions(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));

        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE));
        $this->assertEquals(1, $columnRestrictionModel->create(1, 1, 1, ColumnRestrictionModel::RULE_ALLOW_TASK_OPEN_CLOSE));

        $this->assertTrue($projectRoleHelper->canChangeTaskStatusInColumn(1, 1));
        $this->assertFalse($projectRoleHelper->canChangeTaskStatusInColumn(1, 2));
    }

    public function testIsDraggableWithProjectMember(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertTrue($projectUserRole->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));

        $task = $taskFinderModel->getById(1);
        $this->assertTrue($projectRoleHelper->isDraggable($task));
    }

    public function testIsDraggableWithClosedTask(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $taskStatusModel = new TaskStatusModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertTrue($projectUserRole->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertTrue($taskStatusModel->close(1));

        $task = $taskFinderModel->getById(1);
        $this->assertFalse($projectRoleHelper->isDraggable($task));
    }

    public function testIsDraggableWithColumnRestrictions(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $columnMoveRestrictionModel = new ColumnMoveRestrictionModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertEquals(1, $columnMoveRestrictionModel->create(1, 1, 2, 3));

        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'column_id' => 1]));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'column_id' => 2]));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'column_id' => 3]));
        $this->assertEquals(4, $taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'column_id' => 4]));

        $task = $taskFinderModel->getById(1);
        $this->assertFalse($projectRoleHelper->isDraggable($task));

        $task = $taskFinderModel->getById(2);
        $this->assertTrue($projectRoleHelper->isDraggable($task));

        $task = $taskFinderModel->getById(3);
        $this->assertTrue($projectRoleHelper->isDraggable($task));

        $task = $taskFinderModel->getById(4);
        $this->assertFalse($projectRoleHelper->isDraggable($task));
    }

    public function testCanMoveTaskWithOnlyAssignedColumnMoveRestriction(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $columnMoveRestrictionModel = new ColumnMoveRestrictionModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user2']));
        $this->assertEquals(3, $userModel->create(['username' => 'user3']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertEquals(1, $columnMoveRestrictionModel->create(1, 1, 1, 2, true));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));

        // Assigned to current user (id=2): allowed between columns 1 and 2, denied to column 3
        $this->assertTrue($projectRoleHelper->canMoveTask(1, 1, 2, 2));
        $this->assertTrue($projectRoleHelper->canMoveTask(1, 2, 1, 2));
        $this->assertFalse($projectRoleHelper->canMoveTask(1, 1, 3, 2));

        // Unassigned (owner_id=0) or assigned to another user (owner_id=3): denied
        $this->assertFalse($projectRoleHelper->canMoveTask(1, 1, 2, 0));
        $this->assertFalse($projectRoleHelper->canMoveTask(1, 1, 2, 3));
        $this->assertFalse($projectRoleHelper->canMoveTask(1, 1, 1, 0));
    }

    public function testCanMoveTaskToAnotherProject(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Member']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Custom']));

        $this->assertTrue($projectUserRole->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $projectRoleModel->create(2, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(2, 2, 'Custom Role'));

        $this->assertTrue($projectRoleHelper->canMoveTaskToAnotherProject(1));
        $this->assertTrue($projectRoleHelper->canMoveTaskToAnotherProject(2));
    }

    public function testCanMoveTaskToAnotherProjectWithTaskMoveRestriction(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));
        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_MOVE));

        $this->assertFalse($projectRoleHelper->canMoveTaskToAnotherProject(1));
    }

    public function testCanMoveTaskToAnotherProjectWithColumnMoveRestriction(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $columnMoveRestrictionModel = new ColumnMoveRestrictionModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));
        $this->assertEquals(1, $columnMoveRestrictionModel->create(1, 1, 1, 2));

        $this->assertFalse($projectRoleHelper->canMoveTaskToAnotherProject(1));
    }

    public function testCanReorderColumnWithProjectMember(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user2']));
        $this->assertEquals(3, $userModel->create(['username' => 'user3']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertTrue($projectUserRole->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task', 'column_id' => 1, 'owner_id' => 3]));

        $this->assertTrue($projectRoleHelper->canReorderColumn(1, 1, 1));
    }

    public function testCanReorderColumnWithTaskMoveRestriction(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectRoleRestrictionModel = new ProjectRoleRestrictionModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));
        $this->assertEquals(1, $projectRoleRestrictionModel->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_MOVE));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task', 'column_id' => 1, 'owner_id' => 2]));

        $this->assertFalse($projectRoleHelper->canReorderColumn(1, 1, 1));
        $this->assertFalse($projectRoleHelper->canReorderColumn(1, 1, 2));
    }

    public function testCanReorderColumnWithColumnMoveRestriction(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $columnMoveRestrictionModel = new ColumnMoveRestrictionModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));
        $this->assertEquals(1, $columnMoveRestrictionModel->create(1, 1, 2, 3));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task 1', 'column_id' => 1]));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'Task 2', 'column_id' => 2]));

        $this->assertFalse($projectRoleHelper->canReorderColumn(1, 1, 1));
        $this->assertTrue($projectRoleHelper->canReorderColumn(1, 1, 2));
    }

    public function testCanReorderColumnWithOnlyAssignedColumnMoveRestriction(): void
    {
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $columnMoveRestrictionModel = new ColumnMoveRestrictionModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskStatusModel = new TaskStatusModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user2']));
        $this->assertEquals(3, $userModel->create(['username' => 'user3']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(2, $this->container['swimlaneModel']->create(1, 'Swimlane 2'));
        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));
        $this->assertEquals(1, $columnMoveRestrictionModel->create(1, 1, 1, 2, true));

        // Column 1, swimlane 1: only tasks assigned to the current user
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'Mine', 'column_id' => 1, 'swimlane_id' => 1, 'owner_id' => 2]));

        // Column 1, swimlane 2: a task assigned to another user
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'Other', 'column_id' => 1, 'swimlane_id' => 2, 'owner_id' => 3]));

        // Column 2, swimlane 1: an unassigned task
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 1, 'title' => 'Unassigned', 'column_id' => 2, 'swimlane_id' => 1]));

        $this->assertTrue($projectRoleHelper->canReorderColumn(1, 1, 1));
        $this->assertFalse($projectRoleHelper->canReorderColumn(1, 2, 1));
        $this->assertFalse($projectRoleHelper->canReorderColumn(1, 1, 2));

        // A closed task assigned to another user is reordered too
        $this->assertEquals(4, $taskCreationModel->create(['project_id' => 1, 'title' => 'Closed', 'column_id' => 1, 'swimlane_id' => 1, 'owner_id' => 3]));
        $this->assertTrue($taskStatusModel->close(4));

        $this->assertFalse($projectRoleHelper->canReorderColumn(1, 1, 1));
    }

    public function testCanRemoveTask(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectRoleHelper = new ProjectRoleHelper($this->container);
        $projectModel = new ProjectModel($this->container);
        $userModel = new UserModel($this->container);
        $userSessionModel = new UserSession($this->container);

        $this->assertNotFalse($userModel->create(['username' => 'toto', 'password' => '123456']));
        $this->assertNotFalse($userModel->create(['username' => 'toto2', 'password' => '123456']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project #1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'TaskViewController #1', 'project_id' => 1, 'creator_id' => 1]));
        $this->assertEquals(2, $taskCreationModel->create(['title' => 'TaskViewController #2', 'project_id' => 1, 'creator_id' => 2]));
        $this->assertEquals(3, $taskCreationModel->create(['title' => 'TaskViewController #3', 'project_id' => 1, 'creator_id' => 3]));
        $this->assertEquals(4, $taskCreationModel->create(['title' => 'TaskViewController #4', 'project_id' => 1]));

        // User #1 can remove everything
        $user = $userModel->getById(1);
        $this->assertNotEmpty($user);
        $userSessionModel->initialize($user);

        $task = $taskFinderModel->getById(1);
        $this->assertNotEmpty($task);
        $this->assertTrue($projectRoleHelper->canRemoveTask($task));

        // User #2 can't remove the TaskViewController #1
        $user = $userModel->getById(2);
        $this->assertNotEmpty($user);
        $userSessionModel->initialize($user);

        $task = $taskFinderModel->getById(1);
        $this->assertNotEmpty($task);
        $this->assertFalse($projectRoleHelper->canRemoveTask($task));

        // User #1 can remove everything
        $user = $userModel->getById(1);
        $this->assertNotEmpty($user);
        $userSessionModel->initialize($user);

        $task = $taskFinderModel->getById(2);
        $this->assertNotEmpty($task);
        $this->assertTrue($projectRoleHelper->canRemoveTask($task));

        // User #2 can remove his own TaskViewController
        $user = $userModel->getById(2);
        $this->assertNotEmpty($user);
        $userSessionModel->initialize($user);

        $task = $taskFinderModel->getById(2);
        $this->assertNotEmpty($task);
        $this->assertTrue($projectRoleHelper->canRemoveTask($task));

        // User #1 can remove everything
        $user = $userModel->getById(1);
        $this->assertNotEmpty($user);
        $userSessionModel->initialize($user);

        $task = $taskFinderModel->getById(3);
        $this->assertNotEmpty($task);
        $this->assertTrue($projectRoleHelper->canRemoveTask($task));

        // User #2 can't remove the TaskViewController #3
        $user = $userModel->getById(2);
        $this->assertNotEmpty($user);
        $userSessionModel->initialize($user);

        $task = $taskFinderModel->getById(3);
        $this->assertNotEmpty($task);
        $this->assertFalse($projectRoleHelper->canRemoveTask($task));

        // User #1 can remove everything
        $user = $userModel->getById(1);
        $this->assertNotEmpty($user);
        $userSessionModel->initialize($user);

        $task = $taskFinderModel->getById(4);
        $this->assertNotEmpty($task);
        $this->assertTrue($projectRoleHelper->canRemoveTask($task));

        // User #2 can't remove the TaskViewController #4
        $user = $userModel->getById(2);
        $this->assertNotEmpty($user);
        $userSessionModel->initialize($user);

        $task = $taskFinderModel->getById(4);
        $this->assertNotEmpty($task);
        $this->assertFalse($projectRoleHelper->canRemoveTask($task));
    }

    private function createCustomRoleMember(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRole = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
        ];

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));

        $this->assertEquals(1, $projectRoleModel->create(1, 'Custom Role'));
        $this->assertTrue($projectUserRole->addUser(1, 2, 'Custom Role'));
    }
}
