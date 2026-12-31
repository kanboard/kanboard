<?php

declare(strict_types=1);

namespace KanboardTests\units\Auth;

use KanboardTests\units\Base;
use Kanboard\Auth\ReverseProxyAuth;
use Kanboard\Core\Security\Role;
use Kanboard\Model\UserModel;
use Kanboard\Core\Http\Request;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class ReverseProxyAuthTest extends Base
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->container['request'] = $this
            ->getMockBuilder(Request::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['getRemoteUser'])
            ->getMock();
    }

    public function testGetName(): void
    {
        $provider = new ReverseProxyAuth($this->container);
        $this->assertEquals('ReverseProxy', $provider->getName());
    }

    public function testAuthenticateSuccess(): void
    {
        $this->container['request']
            ->expects($this->once())
            ->method('getRemoteUser')
            ->willReturn('admin');

        $provider = new ReverseProxyAuth($this->container);
        $this->assertTrue($provider->authenticate());
    }

    public function testAuthenticateFailure(): void
    {
        $this->container['request']
            ->expects($this->once())
            ->method('getRemoteUser')
            ->willReturn('');

        $provider = new ReverseProxyAuth($this->container);
        $this->assertFalse($provider->authenticate());
    }

    public function testValidSession(): void
    {
        $this->container['request']
            ->expects($this->once())
            ->method('getRemoteUser')
            ->willReturn('admin');

        $_SESSION['user'] = [
            'username' => 'admin'
        ];

        $provider = new ReverseProxyAuth($this->container);
        $this->assertTrue($provider->isValidSession());
    }

    public function testInvalidSession(): void
    {
        $this->container['request']
            ->expects($this->once())
            ->method('getRemoteUser')
            ->willReturn('foobar');

        $_SESSION['user'] = [
            'username' => 'admin'
        ];

        $provider = new ReverseProxyAuth($this->container);
        $this->assertFalse($provider->isValidSession());
    }

    public function testRoleForNewUser(): void
    {
        $this->container['request']
            ->expects($this->once())
            ->method('getRemoteUser')
            ->willReturn('someone');

        $provider = new ReverseProxyAuth($this->container);
        $this->assertTrue($provider->authenticate());

        $user = $provider->getUser();
        $this->assertEquals(Role::APP_USER, $user->getRole());
    }

    public function testRoleIsPreservedForExistingUser(): void
    {
        $this->container['request']
            ->expects($this->once())
            ->method('getRemoteUser')
            ->willReturn('someone');

        $provider = new ReverseProxyAuth($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'someone', 'role' => Role::APP_MANAGER]));

        $this->assertTrue($provider->authenticate());

        $user = $provider->getUser();
        $this->assertEquals(Role::APP_MANAGER, $user->getRole());
    }
}
