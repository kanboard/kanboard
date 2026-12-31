<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\TaskStatusController;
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
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskStatusControllerTest extends Base
{
    public function testCloseTaskAsProjectMember(): void
    {
        $this->createProject(Role::PROJECT_MEMBER);
        $this->buildRequest(true, 'redirect');

        (new TaskStatusController($this->container))->close();

        $this->assertEquals(0, $this->container['taskFinderModel']->getById(1)['is_active']);
    }

    public function testCloseTaskWithProjectRestriction(): void
    {
        $this->createProject('Custom Role');
        $this->assertEquals(1, (new ProjectRoleRestrictionModel($this->container))->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE));
        $this->buildRequest(true);

        try {
            (new TaskStatusController($this->container))->close();
            $this->fail('A custom role without open/close permission must not be able to close a task');
        } catch (AccessForbiddenException) {
            $this->assertEquals(1, $this->container['taskFinderModel']->getById(1)['is_active']);
        }
    }

    public function testOpenTaskWithProjectRestriction(): void
    {
        $this->createProject('Custom Role');
        $this->assertTrue($this->container['taskStatusModel']->close(1));
        $this->assertEquals(1, (new ProjectRoleRestrictionModel($this->container))->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE));
        $this->buildRequest(true);

        try {
            (new TaskStatusController($this->container))->open();
            $this->fail('A custom role without open/close permission must not be able to open a task');
        } catch (AccessForbiddenException) {
            $this->assertEquals(0, $this->container['taskFinderModel']->getById(1)['is_active']);
        }
    }

    public function testCloseConfirmationWithProjectRestriction(): void
    {
        $this->createProject('Custom Role');
        $this->assertEquals(1, (new ProjectRoleRestrictionModel($this->container))->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE));
        $this->buildRequest(false);

        $this->expectException(AccessForbiddenException::class);
        (new TaskStatusController($this->container))->close();
    }

    public function testCloseTaskWithColumnRestriction(): void
    {
        $this->createProject('Custom Role');
        $this->assertEquals(1, (new ColumnRestrictionModel($this->container))->create(1, 1, 1, ColumnRestrictionModel::RULE_BLOCK_TASK_OPEN_CLOSE));
        $this->buildRequest(true);

        try {
            (new TaskStatusController($this->container))->close();
            $this->fail('The column restriction must be applied');
        } catch (AccessForbiddenException) {
            $this->assertEquals(1, $this->container['taskFinderModel']->getById(1)['is_active']);
        }
    }

    public function testCloseTaskWhenColumnRuleOverridesProjectRestriction(): void
    {
        $this->createProject('Custom Role');
        $this->assertEquals(1, (new ProjectRoleRestrictionModel($this->container))->create(1, 1, ProjectRoleRestrictionModel::RULE_TASK_OPEN_CLOSE));
        $this->assertEquals(1, (new ColumnRestrictionModel($this->container))->create(1, 1, 1, ColumnRestrictionModel::RULE_ALLOW_TASK_OPEN_CLOSE));
        $this->buildRequest(true, 'redirect');

        (new TaskStatusController($this->container))->close();

        $this->assertEquals(0, $this->container['taskFinderModel']->getById(1)['is_active']);
    }

    private function buildRequest(bool $confirmation, $responseMethod = null): void
    {
        $params = ['task_id' => 1];

        if ($confirmation) {
            $params['confirmation'] = 'yes';
            $params['csrf_token'] = $this->container['token']->getCSRFToken();
        }

        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], $params);

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();

        $this->container['response']
            ->expects($responseMethod === 'redirect' ? $this->once() : $this->never())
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
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'column_id' => 1, 'title' => 'Task']));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'user',
        ];
    }
}
