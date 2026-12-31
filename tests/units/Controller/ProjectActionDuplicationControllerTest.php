<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ProjectActionDuplicationController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\TaskModel;
use KanboardTests\units\Base;

class ProjectActionDuplicationControllerTest extends Base
{
    public function testSaveSkipsActionsWithDestinationProjectWhereUserCannotCreateTasks(): void
    {
        $this->assertEquals(2, $this->container['userModel']->create(['username' => 'user']));

        $this->assertEquals(1, $this->container['projectModel']->create(['name' => 'Source']));
        $this->assertEquals(2, $this->container['projectModel']->create(['name' => 'Target']));
        $this->assertEquals(3, $this->container['projectModel']->create(['name' => 'Read only']));
        $this->assertEquals(4, $this->container['projectModel']->create(['name' => 'Writable']));

        $this->assertTrue($this->container['projectUserRoleModel']->addUser(1, 2, Role::PROJECT_VIEWER));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(2, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(3, 2, Role::PROJECT_VIEWER));
        $this->assertTrue($this->container['projectUserRoleModel']->addUser(4, 2, Role::PROJECT_MEMBER));

        $this->assertEquals(1, $this->container['actionModel']->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CLOSE,
            'action_name' => '\Kanboard\Action\TaskMoveAnotherProject',
            'params' => ['column_id' => 1, 'project_id' => 3],
        ]));

        $this->assertEquals(2, $this->container['actionModel']->create([
            'project_id' => 1,
            'event_name' => TaskModel::EVENT_CLOSE,
            'action_name' => '\Kanboard\Action\TaskMoveAnotherProject',
            'params' => ['column_id' => 1, 'project_id' => 4],
        ]));

        $this->container['userSession']->initialize($this->container['userModel']->getById(2));

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 2],
            [
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'src_project_id' => 1,
            ],
            [],
            []
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();

        $this->container['response']
            ->expects($this->once())
            ->method('redirect');

        $controller = new ProjectActionDuplicationController($this->container);
        $controller->save();

        $actions = $this->container['actionModel']->getAllByProject(2);
        $this->assertCount(1, $actions);
        $this->assertEquals(['column_id' => 5, 'project_id' => 4], $actions[0]['params']);
    }
}
