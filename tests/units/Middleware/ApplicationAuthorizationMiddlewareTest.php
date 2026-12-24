<?php

declare(strict_types=1);

namespace KanboardTests\units\Middleware;

use KanboardTests\units\Base;
use Kanboard\Middleware\ApplicationAuthorizationMiddleware;
use stdClass;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Helper\UserHelper;

class ApplicationAuthorizationMiddlewareTest extends Base
{
    private ?ApplicationAuthorizationMiddleware $middleware = null;
    private $nextMiddleware;

    protected function setUp(): void
    {
        parent::setUp();

        $this->container['helper'] = new stdClass();

        $this->container['helper']->user = $this
            ->getMockBuilder(UserHelper::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['hasAccess'])
            ->getMock();

        $this->nextMiddleware = $this
            ->getMockBuilder(ApplicationAuthorizationMiddleware::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['execute'])
            ->getMock();

        $this->middleware = new ApplicationAuthorizationMiddleware($this->container);
        $this->middleware->setNextMiddleware($this->nextMiddleware);
    }

    public function testWithAccessDenied(): void
    {
        $this->container['helper']->user
            ->expects($this->once())
            ->method('hasAccess')
            ->willReturn(false);

        $this->nextMiddleware
            ->expects($this->never())
            ->method('execute');

        $this->expectException(AccessForbiddenException::class);
        $this->middleware->execute();
    }

    public function testWithAccessGranted(): void
    {
        $this->container['helper']->user
            ->expects($this->once())
            ->method('hasAccess')
            ->willReturn(true);

        $this->nextMiddleware
            ->expects($this->once())
            ->method('execute');

        $this->middleware->execute();
    }
}
