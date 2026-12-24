<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ActionCreationController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Core\Template;
use Kanboard\Model\TaskModel;
use KanboardTests\units\Base;

class ActionCreationControllerTest extends Base
{
    public function testSaveWithDestinationProjectNotAccessible(): void
    {
        $this->createProjects();
        $this->buildSaveRequest(3);

        $controller = new ActionCreationController($this->container);

        try {
            $controller->save();
            $this->fail('An action with an inaccessible destination project must be rejected');
        } catch (AccessForbiddenException) {
            $this->assertEmpty($this->container['actionModel']->getAllByProject(1));
        }
    }

    public function testSaveWithDestinationProjectAsViewer(): void
    {
        $this->createProjects(Role::PROJECT_VIEWER);
        $this->buildSaveRequest(2);

        $controller = new ActionCreationController($this->container);

        try {
            $controller->save();
            $this->fail('An action with a destination project where the user cannot create tasks must be rejected');
        } catch (AccessForbiddenException) {
            $this->assertEmpty($this->container['actionModel']->getAllByProject(1));
        }
    }

    public function testParamsListsOnlyDestinationProjectsAllowingTaskCreation(): void
    {
        $this->createProjects(Role::PROJECT_MANAGER);
        $this->assertEquals(4, $this->container['projectModel']->create(['name' => 'Project D']));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(4, 2, Role::PROJECT_VIEWER));

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 1],
            [
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'event_name' => TaskModel::EVENT_CREATE,
                'action_name' => '\Kanboard\Action\TaskDuplicateAnotherProject',
            ],
            [],
            []
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['html'])
            ->getMock();

        $this->container['response']
            ->expects($this->once())
            ->method('html');

        $params = new \ArrayObject();
        $this->container['template'] = $this->createStub(Template::class);
        $this->container['template']
            ->method('render')
            ->willReturnCallback(function ($template, array $templateParams = []) use ($params): string {
                $params[$template] = $templateParams;
                return '';
            });

        $controller = new ActionCreationController($this->container);
        $controller->params();

        $this->assertSame([2 => 'Project B'], $params['action_creation/params']['projects_list']);
    }

    public function testSaveWithDestinationProjectAccessible(): void
    {
        $this->createProjects(Role::PROJECT_MANAGER);
        $this->buildSaveRequest(2);

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();

        $this->container['response']
            ->expects($this->once())
            ->method('redirect');

        $controller = new ActionCreationController($this->container);
        $controller->save();

        $actions = $this->container['actionModel']->getAllByProject(1);
        $this->assertCount(1, $actions);
        $this->assertEquals(['column_id' => 1, 'project_id' => 2], $actions[0]['params']);
    }

    private function buildSaveRequest(int $destination_project_id): void
    {
        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 1],
            [
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'event_name' => TaskModel::EVENT_CREATE,
                'action_name' => '\Kanboard\Action\TaskDuplicateAnotherProject',
                'params' => [
                    'column_id' => 1,
                    'project_id' => $destination_project_id,
                ],
            ],
            [],
            []
        );
    }

    private function createProjects($destination_role = Role::PROJECT_MANAGER): void
    {
        $this->assertEquals(2, $this->container['userModel']->create(['username' => 'user1']));

        $this->assertEquals(1, $this->container['projectModel']->create(['name' => 'Project A']));
        $this->assertEquals(2, $this->container['projectModel']->create(['name' => 'Project B']));
        $this->assertEquals(3, $this->container['projectModel']->create(['name' => 'Project C']));

        $this->assertTrue($this->container['projectUserRoleModel']->addUser(1, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(2, 2, $destination_role));

        $this->container['userSession']->initialize($this->container['userModel']->getById(2));
    }
}
