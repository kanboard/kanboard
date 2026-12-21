<?php

namespace KanboardTests\units\Middleware;

use KanboardTests\units\Base;
use Kanboard\Middleware\AuthenticationMiddleware;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class AuthenticationMiddlewareTest extends Base
{
    private ?AuthenticationMiddleware $middleware = null;
    private $nextMiddleware;

    protected function setUp(): void
    {
        parent::setUp();

        $this->container['authenticationManager'] = $this
            ->getMockBuilder('Kanboard\Core\Security\AuthenticationManager')
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['checkCurrentSession'])
            ->getMock();

        $this->container['applicationAuthorization'] = $this
            ->getMockBuilder('Kanboard\Core\Security\Authorization')
            ->setConstructorArgs([new \Kanboard\Core\Security\AccessMap()])
            ->onlyMethods(['isAllowed'])
            ->getMock();

        $this->container['response'] = $this
            ->getMockBuilder('Kanboard\Core\Http\Response')
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();

        $this->container['userSession'] = $this
            ->getMockBuilder('Kanboard\Core\User\UserSession')
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['isLogged'])
            ->getMock();

        $this->nextMiddleware = $this
            ->getMockBuilder('Kanboard\Middleware\AuthenticationMiddleware')
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['execute'])
            ->getMock();

        $this->middleware = new AuthenticationMiddleware($this->container);
        $this->middleware->setNextMiddleware($this->nextMiddleware);
    }

    public function testWithBadSession(): void
    {
        $this->container['authenticationManager']
            ->expects($this->once())
            ->method('checkCurrentSession')
            ->willReturn(false);

        $this->nextMiddleware
            ->expects($this->never())
            ->method('execute');

        $this->middleware->execute();
    }

    public function testWithPublicAction(): void
    {
        $this->container['authenticationManager']
            ->expects($this->once())
            ->method('checkCurrentSession')
            ->willReturn(true);

        $this->container['applicationAuthorization']
            ->expects($this->once())
            ->method('isAllowed')
            ->willReturn(true);

        $this->nextMiddleware
            ->expects($this->never())
            ->method('execute');

        $this->middleware->execute();
    }

    public function testWithNotAuthenticatedUser(): void
    {
        $this->container['authenticationManager']
            ->expects($this->once())
            ->method('checkCurrentSession')
            ->willReturn(true);

        $this->container['applicationAuthorization']
            ->expects($this->once())
            ->method('isAllowed')
            ->willReturn(false);

        $this->container['userSession']
            ->expects($this->once())
            ->method('isLogged')
            ->willReturn(false);

        $this->container['response']
            ->expects($this->once())
            ->method('redirect');

        $this->nextMiddleware
            ->expects($this->never())
            ->method('execute');

        $this->middleware->execute();
    }

    public function testWithAuthenticatedUser(): void
    {
        $this->container['authenticationManager']
            ->expects($this->once())
            ->method('checkCurrentSession')
            ->willReturn(true);

        $this->container['applicationAuthorization']
            ->expects($this->once())
            ->method('isAllowed')
            ->willReturn(false);

        $this->container['userSession']
            ->expects($this->once())
            ->method('isLogged')
            ->willReturn(true);

        $this->container['response']
            ->expects($this->never())
            ->method('redirect');

        $this->nextMiddleware
            ->expects($this->once())
            ->method('execute');

        $this->middleware->execute();
    }
}
