<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ProjectEditController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class ProjectEditControllerTest extends Base
{
    public function testUpdateRejectsRequestWithoutCSRFToken(): void
    {
        $this->createPersonalProject();

        $this->container['request'] = new Request($this->container, ['REQUEST_METHOD' => 'GET'], ['project_id' => 1]);
        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect', 'html'])
            ->getMock();
        $this->container['response']->expects($this->never())->method('redirect');
        $this->container['response']->expects($this->never())->method('html');

        try {
            (new ProjectEditController($this->container))->update();
            $this->fail('AccessForbiddenException was not thrown');
        } catch (AccessForbiddenException) {
        }

        $project = $this->container['projectModel']->getById(1);
        $this->assertEquals(1, $project['is_private']);
        $this->assertEquals(1, $project['per_swimlane_task_limits']);
    }

    public function testUpdateWithCSRFToken(): void
    {
        $this->createPersonalProject();

        $this->container['request'] = new Request(
            $this->container,
            ['REQUEST_METHOD' => 'POST'],
            ['project_id' => 1],
            [
                'csrf_token' => $this->container['token']->getCSRFToken(),
                'name' => 'Renamed',
                'is_private' => 1,
                'per_swimlane_task_limits' => 1,
            ]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();
        $this->container['response']->expects($this->once())->method('redirect');

        (new ProjectEditController($this->container))->update();

        $project = $this->container['projectModel']->getById(1);
        $this->assertSame('Renamed', $project['name']);
        $this->assertEquals(1, $project['is_private']);
    }

    private function createPersonalProject(): void
    {
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'manager', 'role' => Role::APP_MANAGER]));
        $this->assertEquals(1, $projectModel->create(['name' => 'Personal', 'is_private' => 1, 'per_swimlane_task_limits' => 1], 2, true));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_MANAGER,
            'username' => 'manager',
        ];
    }
}
