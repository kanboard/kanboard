<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\ActionModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\UserModel;
use Kanboard\Model\ColumnModel;
use Kanboard\Model\CategoryModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\SwimlaneModel;
use Kanboard\Core\Security\Role;

class ActionModelTest extends Base
{
    public function testCreate(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 1, 'color_id' => 'red'],
        ]));
    }

    public function testRemove(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 1, 'color_id' => 'red'],
        ]));

        $this->assertNotEmpty($actionModel->getById(1));
        $this->assertTrue($actionModel->remove(1));
        $this->assertEmpty($actionModel->getById(1));
    }

    public function testGetById(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 1, 'color_id' => 'red'],
        ]));

        $action = $actionModel->getById(1);
        $this->assertNotEmpty($action);
        $this->assertEquals(1, $action['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorColumn', $action['action_name']);
        $this->assertEquals(TaskModel::EVENT_CREATE, $action['event_name']);
        $this->assertEquals(['column_id' => 1, 'color_id' => 'red'], $action['params']);
    }

    public function testGetProjectId(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 1, 'color_id' => 'red'],
        ]));

        $this->assertEquals(1, $actionModel->getProjectId(1));
        $this->assertSame(0, $actionModel->getProjectId(42));
    }

    public function testGetAll(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 1, 'color_id' => 'red'],
        ]));

        $this->assertEquals(2, $actionModel->create([
            'project_id' => 2,
            'event_name' => TaskModel::EVENT_MOVE_COLUMN,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 6, 'color_id' => 'blue'],
        ]));

        $actions = $actionModel->getAll();
        $this->assertCount(2, $actions);

        $this->assertEquals(1, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorColumn', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_CREATE, $actions[0]['event_name']);
        $this->assertEquals(['column_id' => 1, 'color_id' => 'red'], $actions[0]['params']);

        $this->assertEquals(2, $actions[1]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorColumn', $actions[1]['action_name']);
        $this->assertEquals(TaskModel::EVENT_MOVE_COLUMN, $actions[1]['event_name']);
        $this->assertEquals(['column_id' => 6, 'color_id' => 'blue'], $actions[1]['params']);
    }

    public function testGetAllByProject(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 1, 'color_id' => 'red'],
        ]));

        $this->assertEquals(2, $actionModel->create([
            'project_id' => 2,
            'event_name' => TaskModel::EVENT_MOVE_COLUMN,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 6, 'color_id' => 'blue'],
        ]));

        $actions = $actionModel->getAllByProject(1);
        $this->assertCount(1, $actions);

        $this->assertEquals(1, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorColumn', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_CREATE, $actions[0]['event_name']);
        $this->assertEquals(['column_id' => 1, 'color_id' => 'red'], $actions[0]['params']);


        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(1, $actions);

        $this->assertEquals(2, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorColumn', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_MOVE_COLUMN, $actions[0]['event_name']);
        $this->assertEquals(['column_id' => 6, 'color_id' => 'blue'], $actions[0]['params']);
    }

    public function testGetAllByUser(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));
        $this->assertEquals(3, $projectModel->create(['name' => 'test4', 'is_active' => 0]));

        $this->assertEquals(2, $userModel->create(['username' => 'user1']));
        $this->assertEquals(3, $userModel->create(['username' => 'user2']));

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_VIEWER));
        $this->assertTrue($projectUserRoleModel->addUser(2, 3, Role::PROJECT_MANAGER));
        $this->assertTrue($projectUserRoleModel->addUser(3, 3, Role::PROJECT_MANAGER));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 1, 'color_id' => 'red'],
        ]));

        $this->assertEquals(2, $actionModel->create([
            'project_id' => 2,
            'event_name' => TaskModel::EVENT_MOVE_COLUMN,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 6, 'color_id' => 'blue'],
        ]));

        $this->assertEquals(3, $actionModel->create([
            'project_id' => 3,
            'event_name' => TaskModel::EVENT_MOVE_COLUMN,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 10, 'color_id' => 'green'],
        ]));

        $actions = $actionModel->getAllByUser(1);
        $this->assertCount(0, $actions);

        $actions = $actionModel->getAllByUser(2);
        $this->assertCount(1, $actions);

        $this->assertEquals(1, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorColumn', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_CREATE, $actions[0]['event_name']);
        $this->assertEquals(['column_id' => 1, 'color_id' => 'red'], $actions[0]['params']);

        $actions = $actionModel->getAllByUser(3);
        $this->assertCount(1, $actions);

        $this->assertEquals(2, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorColumn', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_MOVE_COLUMN, $actions[0]['event_name']);
        $this->assertEquals(['column_id' => 6, 'color_id' => 'blue'], $actions[0]['params']);
    }

    public function testDuplicateWithColumnAndColorParameter(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 1, 'color_id' => 'red'],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(1, $actions);

        $this->assertEquals(2, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorColumn', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_CREATE, $actions[0]['event_name']);
        $this->assertEquals(['column_id' => 5, 'color_id' => 'red'], $actions[0]['params']);
    }

    public function testDuplicateWithColumnsParameter(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['src_column_id' => 1, 'dst_column_id' => 2, 'dest_column_id' => 3],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(1, $actions);

        $this->assertEquals(2, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorColumn', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_CREATE, $actions[0]['event_name']);
        $this->assertEquals(['src_column_id' => 5, 'dst_column_id' => 6, 'dest_column_id' => 7], $actions[0]['params']);
    }

    public function testDuplicateWithColumnParameterNotfound(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);
        $columnModel = new ColumnModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertTrue($columnModel->update(2, 'My unique column'));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 1, 'color_id' => 'red'],
        ]));

        $this->assertEquals(2, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_MOVE_COLUMN,
            'action_name' => '\Kanboard\Action\TaskAssignColorColumn',
            'params' => ['column_id' => 2, 'color_id' => 'green'],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(1, $actions);

        $this->assertEquals(2, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorColumn', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_CREATE, $actions[0]['event_name']);
        $this->assertEquals(['column_id' => 5, 'color_id' => 'red'], $actions[0]['params']);
    }

    public function testDuplicateWithProjectParameter(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));
        $this->assertEquals(3, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CLOSE,
            'action_name' => '\Kanboard\Action\TaskDuplicateAnotherProject',
            'params' => ['column_id' => 1, 'project_id' => 3],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(1, $actions);

        $this->assertEquals(2, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskDuplicateAnotherProject', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_CLOSE, $actions[0]['event_name']);
        $this->assertEquals(['column_id' => 5, 'project_id' => 3], $actions[0]['params']);
    }

    public function testDuplicateSkipsActionsWithDestinationProjectWhereUserCannotCreateTasks(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'user']));
        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));
        $this->assertEquals(3, $projectModel->create(['name' => 'test3']));
        $this->assertEquals(4, $projectModel->create(['name' => 'test4']));

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_VIEWER));
        $this->assertTrue($projectUserRoleModel->addUser(2, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($projectUserRoleModel->addUser(3, 2, Role::PROJECT_VIEWER));
        $this->assertTrue($projectUserRoleModel->addUser(4, 2, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CLOSE,
            'action_name' => '\Kanboard\Action\TaskMoveAnotherProject',
            'params' => ['column_id' => 1, 'project_id' => 3],
        ]));

        $this->assertEquals(2, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CLOSE,
            'action_name' => '\Kanboard\Action\TaskDuplicateAnotherProject',
            'params' => ['column_id' => 1, 'project_id' => 4],
        ]));

        $this->container['userSession']->initialize($userModel->getById(2));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(1, $actions);
        $this->assertEquals('\Kanboard\Action\TaskDuplicateAnotherProject', $actions[0]['action_name']);
        $this->assertEquals(['column_id' => 5, 'project_id' => 4], $actions[0]['params']);
    }

    public function testDuplicateWithProjectParameterIdenticalToDestination(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CLOSE,
            'action_name' => '\Kanboard\Action\TaskDuplicateAnotherProject',
            'params' => ['column_id' => 1, 'project_id' => 2],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(0, $actions);
    }

    public function testDuplicateWithUserParameter(): void
    {
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(2, $userModel->create(['username' => 'user1']));

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(2, 2, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_MOVE_COLUMN,
            'action_name' => '\Kanboard\Action\TaskAssignSpecificUser',
            'params' => ['column_id' => 1, 'user_id' => 2],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(1, $actions);

        $this->assertEquals(2, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignSpecificUser', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_MOVE_COLUMN, $actions[0]['event_name']);
        $this->assertEquals(['column_id' => 5, 'user_id' => 2], $actions[0]['params']);
    }

    public function testDuplicateWithUserParameterButNotAssignable(): void
    {
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(2, $userModel->create(['username' => 'user1']));

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(2, 2, Role::PROJECT_VIEWER));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_MOVE_COLUMN,
            'action_name' => '\Kanboard\Action\TaskAssignSpecificUser',
            'params' => ['column_id' => 1, 'user_id' => 2],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(0, $actions);
    }

    public function testDuplicateWithUserParameterButNotAvailable(): void
    {
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(2, $userModel->create(['username' => 'user1']));

        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_MOVE_COLUMN,
            'action_name' => '\Kanboard\Action\TaskAssignSpecificUser',
            'params' => ['column_id' => 1, 'owner_id' => 2],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(0, $actions);
    }

    public function testDuplicateWithCategoryParameter(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);
        $categoryModel = new CategoryModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(1, $categoryModel->create(['name' => 'c1', 'project_id' => 1]));
        $this->assertEquals(2, $categoryModel->create(['name' => 'c1', 'project_id' => 2]));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE_UPDATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorCategory',
            'params' => ['column_id' => 1, 'category_id' => 1],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(1, $actions);

        $this->assertEquals(2, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskAssignColorCategory', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_CREATE_UPDATE, $actions[0]['event_name']);
        $this->assertEquals(['column_id' => 5, 'category_id' => 2], $actions[0]['params']);
    }

    public function testDuplicateWithCategoryParameterButDifferentName(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);
        $categoryModel = new CategoryModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(1, $categoryModel->create(['name' => 'c1', 'project_id' => 1]));
        $this->assertEquals(2, $categoryModel->create(['name' => 'c2', 'project_id' => 2]));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE_UPDATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorCategory',
            'params' => ['column_id' => 1, 'category_id' => 1],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(0, $actions);
    }

    public function testDuplicateWithCategoryParameterButNotFound(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);
        $categoryModel = new CategoryModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(1, $categoryModel->create(['name' => 'c1', 'project_id' => 1]));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CREATE_UPDATE,
            'action_name' => '\Kanboard\Action\TaskAssignColorCategory',
            'params' => ['column_id' => 1, 'category_id' => 1],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(0, $actions);
    }

    public function testDuplicateWithSwimlaneParameters(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);
        $swimlaneModel = new SwimlaneModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(3, $swimlaneModel->create(1, 'Urgent'));
        $this->assertEquals(4, $swimlaneModel->create(2, 'Urgent'));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_ASSIGNEE_CHANGE,
            'action_name' => '\Kanboard\Action\TaskMoveSwimlaneAssigned',
            'params' => ['swimlane_id' => 1, 'dest_swimlane_id' => 3],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(1, $actions);

        $this->assertEquals(2, $actions[0]['project_id']);
        $this->assertEquals('\Kanboard\Action\TaskMoveSwimlaneAssigned', $actions[0]['action_name']);
        $this->assertEquals(TaskModel::EVENT_ASSIGNEE_CHANGE, $actions[0]['event_name']);
        $this->assertEquals(['swimlane_id' => 2, 'dest_swimlane_id' => 4], $actions[0]['params']);
    }

    public function testDuplicateWithSwimlaneParameterNotFound(): void
    {
        $projectModel = new ProjectModel($this->container);
        $actionModel = new ActionModel($this->container);
        $swimlaneModel = new SwimlaneModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));

        $this->assertEquals(3, $swimlaneModel->create(1, 'Urgent'));

        $this->assertEquals(1, $actionModel->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_ASSIGNEE_CHANGE,
            'action_name' => '\Kanboard\Action\TaskMoveSwimlaneAssigned',
            'params' => ['dest_swimlane_id' => 3],
        ]));

        $this->assertTrue($actionModel->duplicate(1, 2));

        $actions = $actionModel->getAllByProject(2);
        $this->assertCount(0, $actions);
    }
}
