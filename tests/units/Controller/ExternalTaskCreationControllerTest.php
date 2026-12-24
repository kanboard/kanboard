<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ExternalTaskCreationController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\ExternalTask\ExternalTaskProviderInterface;
use Kanboard\Core\ExternalTask\ProviderNotFoundException;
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

class ExternalTaskCreationControllerTest extends Base
{
    public function testStep3UsesAuthorizedProject(): void
    {
        $this->createProjects();
        $this->buildRequest([
            'title'             => 'External task',
            'project_id'        => 2,
            'column_id'         => 1,
            'swimlane_id'       => 1,
            'creator_id'        => 3,
            'external_provider' => 'Provider',
            'external_uri'      => 'https://example.org/issue/1',
        ], 'redirect');

        $controller = new ExternalTaskCreationController($this->container);
        $controller->step3();

        $task = $this->container['taskFinderModel']->getById(2);
        $this->assertEquals('External task', $task['title']);
        $this->assertEquals(1, $task['project_id']);
        $this->assertEquals(2, $task['creator_id']);
        $this->assertEquals('Provider', $task['external_provider']);
        $this->assertEquals('https://example.org/issue/1', $task['external_uri']);
        $this->assertEquals(0, $this->container['taskFinderModel']->countByProjectId(2));
    }

    public function testStep3StoresRegisteredProviderName(): void
    {
        $this->createProjects();
        $this->buildRequest([
            'title'             => 'External task',
            'column_id'         => 1,
            'swimlane_id'       => 1,
            'external_provider' => '<style>x</style>',
            'external_uri'      => 'https://example.org/issue/1',
        ], 'redirect');

        $controller = new ExternalTaskCreationController($this->container);
        $controller->step3();

        $this->assertSame('Provider', $this->container['taskFinderModel']->getById(2)['external_provider']);
    }

    public function testStep3WithUnknownProvider(): void
    {
        $this->createProjects();
        $this->buildRequest([
            'title'             => 'External task',
            'column_id'         => 1,
            'swimlane_id'       => 1,
            'external_provider' => 'Unknown',
            'external_uri'      => 'https://example.org/issue/1',
        ], 'none', 'Unknown');

        $controller = new ExternalTaskCreationController($this->container);

        try {
            $controller->step3();
            $this->fail('Tasks must not be created with an unregistered provider');
        } catch (ProviderNotFoundException) {
            $this->assertEmpty($this->container['taskFinderModel']->getById(2));
        }
    }

    public function testStep3WithColumnFromAnotherProject(): void
    {
        $this->createProjects();
        $this->buildRequest([
            'title'       => 'External task',
            'project_id'  => 2,
            'column_id'   => 5,
            'swimlane_id' => 2,
        ], 'redirect');

        $controller = new ExternalTaskCreationController($this->container);
        $controller->step3();

        $this->assertEmpty($this->container['taskFinderModel']->getById(2));
    }

    public function testStep3IgnoresAssigneeWithAssigneeRestriction(): void
    {
        $this->createProjects();
        $this->restrictAssigneeForCustomRole();
        $this->buildRequest(['title' => 'External task', 'column_id' => 1, 'swimlane_id' => 1, 'owner_id' => 2], 'redirect');

        $controller = new ExternalTaskCreationController($this->container);
        $controller->step3();

        $task = $this->container['taskFinderModel']->getById(2);
        $this->assertEquals('External task', $task['title']);
        $this->assertEquals(0, $task['owner_id']);
    }

    public function testStep3KeepsAssigneeWithoutRestriction(): void
    {
        $this->createProjects();
        $this->buildRequest(['title' => 'External task', 'column_id' => 1, 'swimlane_id' => 1, 'owner_id' => 2], 'redirect');

        $controller = new ExternalTaskCreationController($this->container);
        $controller->step3();

        $this->assertEquals(2, $this->container['taskFinderModel']->getById(2)['owner_id']);
    }

    public function testStep3WithZeroColumnWhenFirstColumnIsBlockedForCustomRole(): void
    {
        $this->createProjects();
        $this->blockFirstColumnForCustomRole();
        $this->buildRequest([
            'title'       => 'External task',
            'column_id'   => '0',
            'swimlane_id' => 1,
        ], 'redirect');

        $controller = new ExternalTaskCreationController($this->container);
        $controller->step3();

        $this->assertEmpty($this->container['taskFinderModel']->getById(2));
    }

    public function testStep3WithRecurrenceWhenFirstColumnIsBlockedForCustomRole(): void
    {
        $this->createProjects();
        $this->blockFirstColumnForCustomRole();
        $this->buildRequest([
            'title'              => 'External task',
            'column_id'          => 2,
            'swimlane_id'        => 1,
            'recurrence_status'  => TaskModel::RECURRING_STATUS_PENDING,
            'recurrence_trigger' => TaskModel::RECURRING_TRIGGER_CLOSE,
        ], 'none');

        $controller = new ExternalTaskCreationController($this->container);

        try {
            $controller->step3();
            $this->fail('Recurring tasks are created in the first column, so its restrictions must be applied');
        } catch (AccessForbiddenException) {
            $this->assertEmpty($this->container['taskFinderModel']->getById(2));
        }
    }

    public function testStep3WithAllowedColumnWhenFirstColumnIsBlockedForCustomRole(): void
    {
        $this->createProjects();
        $this->blockFirstColumnForCustomRole();
        $this->buildRequest(['title' => 'External task', 'column_id' => 2, 'swimlane_id' => 1], 'redirect');

        $controller = new ExternalTaskCreationController($this->container);
        $controller->step3();

        $this->assertEquals(2, $this->container['taskFinderModel']->getById(2)['column_id']);
    }

    private function buildRequest(array $values, string $responseMethod, string $providerName = 'Provider'): void
    {
        $values['csrf_token'] = $this->container['token']->getCSRFToken();

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 1, 'provider_name' => $providerName],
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

        $provider = $this->createStub(ExternalTaskProviderInterface::class);
        $provider->method('getName')->willReturn('Provider');
        $this->container['externalTaskManager']->register($provider);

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
