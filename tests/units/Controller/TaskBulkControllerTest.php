<?php

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskBulkController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ColumnRestrictionModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectRoleModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskBulkControllerTest extends Base
{
    public function testSaveWithBlockedFirstColumnForCustomRole(): void
    {
        $this->createProjectWithBlockedFirstColumn();
        $this->buildRequest(['column_id' => 1]);

        $controller = new TaskBulkController($this->container);
        $controller->save();

        $this->assertEquals(0, $this->container['taskFinderModel']->countByProjectId(1));
    }

    public function testSaveWithZeroColumnWhenFirstColumnIsBlockedForCustomRole(): void
    {
        $this->createProjectWithBlockedFirstColumn();
        $this->buildRequest(['column_id' => '0']);

        $controller = new TaskBulkController($this->container);
        $controller->save();

        $this->assertEquals(0, $this->container['taskFinderModel']->countByProjectId(1));
    }

    public function testSaveWithAllowedColumnWhenFirstColumnIsBlockedForCustomRole(): void
    {
        $this->createProjectWithBlockedFirstColumn();
        $this->buildRequest(['column_id' => 2]);

        $controller = new TaskBulkController($this->container);
        $controller->save();

        $this->assertEquals(2, $this->container['taskFinderModel']->countByProjectId(1));
        $this->assertEquals(2, $this->container['taskFinderModel']->countByColumnId(1, 2));
    }

    private function buildRequest(array $values): void
    {
        $values += [
            'swimlane_id'    => 1,
            'tasks'          => "Task A\nTask B",
            'color_id'       => 'blue',
            'tags'           => [],
            'priority'       => 0,
            'score'          => 0,
            'time_estimated' => 0,
            'date_due'       => '',
            'owner_id'       => 0,
            'category_id'    => 0,
            'csrf_token'     => $this->container['token']->getCSRFToken(),
        ];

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

        $this->container['response']->expects($this->once())->method('redirect');
        $this->container['response']->expects($this->never())->method('html');
    }

    private function createProjectWithBlockedFirstColumn(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectRoleModel = new ProjectRoleModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $columnRestrictionModel = new ColumnRestrictionModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member']));
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(1, $projectRoleModel->create(1, 'Creator'));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, 'Creator'));
        $this->assertEquals(1, $columnRestrictionModel->create(1, 1, 1, ColumnRestrictionModel::RULE_BLOCK_TASK_CREATION));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'member',
        ];
    }
}
