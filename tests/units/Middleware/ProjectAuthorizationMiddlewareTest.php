<?php

declare(strict_types=1);

namespace KanboardTests\units\Middleware;

use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Http\Request;
use Kanboard\Helper\UserHelper;
use Kanboard\Middleware\ProjectAuthorizationMiddleware;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use KanboardTests\units\Base;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class ProjectAuthorizationMiddlewareTest extends Base
{
    private ?ProjectAuthorizationMiddleware $middleware = null;
    private $nextMiddleware;

    protected function setUp(): void
    {
        parent::setUp();

        $this->container['helper']->user = $this
            ->getMockBuilder(UserHelper::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['hasProjectAccess'])
            ->getMock();

        $this->container['request'] = $this
            ->getMockBuilder(Request::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['getIntegerParam'])
            ->getMock();

        $this->nextMiddleware = $this
            ->getMockBuilder(ProjectAuthorizationMiddleware::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['execute'])
            ->getMock();

        $this->middleware = new ProjectAuthorizationMiddleware($this->container);
        $this->middleware->setNextMiddleware($this->nextMiddleware);
    }

    public function testWithAccessDenied(): void
    {
        $this->container['request']
            ->method('getIntegerParam')
            ->willReturn(123);

        $this->container['helper']->user
            ->expects($this->once())
            ->method('hasProjectAccess')
            ->willReturn(false);

        $this->nextMiddleware
            ->expects($this->never())
            ->method('execute');

        $this->expectException(AccessForbiddenException::class);
        $this->middleware->execute();
    }

    public function testWithAccessGranted(): void
    {
        $this->container['request']
            ->method('getIntegerParam')
            ->willReturn(123);

        $this->container['helper']->user
            ->expects($this->once())
            ->method('hasProjectAccess')
            ->willReturn(true);

        $this->nextMiddleware
            ->expects($this->once())
            ->method('execute');

        $this->middleware->execute();
    }

    public function testWithTaskFromAnotherProject(): void
    {
        $this->createFixtures();

        // The user has access to the project given in the URL but not to the project of the task
        $this->container['request'] = new Request($this->container, [], ['project_id' => 1, 'task_id' => 1]);

        $this->container['helper']->user
            ->expects($this->once())
            ->method('hasProjectAccess')
            ->with($this->anything(), $this->anything(), 2)
            ->willReturn(false);

        $this->nextMiddleware
            ->expects($this->never())
            ->method('execute');

        $this->expectException(AccessForbiddenException::class);
        $this->middleware->execute();
    }

    public function testWithTaskFromTheSameProject(): void
    {
        $this->createFixtures();

        $this->container['request'] = new Request($this->container, [], ['project_id' => 2, 'task_id' => 1]);

        $this->container['helper']->user
            ->expects($this->once())
            ->method('hasProjectAccess')
            ->with($this->anything(), $this->anything(), 2)
            ->willReturn(true);

        $this->nextMiddleware
            ->expects($this->once())
            ->method('execute');

        $this->middleware->execute();
    }

    private function createFixtures(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project B']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 2, 'title' => 'Task B']));
    }
}
