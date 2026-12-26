<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Security;

use KanboardTests\units\Base;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Security\AuthenticationManager;
use Kanboard\Auth\DatabaseAuth;
use Kanboard\Model\UserModel;
use Kanboard\Auth\TotpAuth;
use Kanboard\Auth\ReverseProxyAuth;
use Kanboard\Core\Security\AuthenticationProviderInterface;
use Kanboard\Core\Security\PostAuthenticationProviderInterface;
use Kanboard\Event\AuthFailureEvent;
use Kanboard\Event\AuthSuccessEvent;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class AuthenticationManagerTest extends Base
{
    public function testRegister(): void
    {
        $authManager = new AuthenticationManager($this->container);
        $authManager->register(new DatabaseAuth($this->container));
        $provider = $authManager->getProvider('Database');

        $this->assertInstanceOf(AuthenticationProviderInterface::class, $provider);
    }

    public function testGetProviderNotFound(): void
    {
        $authManager = new AuthenticationManager($this->container);
        $this->expectException('LogicException');
        $authManager->getProvider('Dababase');
    }

    public function testGetPostProviderNotFound(): void
    {
        $authManager = new AuthenticationManager($this->container);
        $this->expectException('LogicException');
        $authManager->getPostAuthenticationProvider();
    }

    public function testGetPostProvider(): void
    {
        $authManager = new AuthenticationManager($this->container);
        $authManager->register(new TotpAuth($this->container));
        $provider = $authManager->getPostAuthenticationProvider();

        $this->assertInstanceOf(PostAuthenticationProviderInterface::class, $provider);
    }

    public function testCheckSessionWhenNobodyIsLogged(): void
    {
        $authManager = new AuthenticationManager($this->container);
        $authManager->register(new DatabaseAuth($this->container));

        $this->assertFalse($this->container['userSession']->isLogged());
        $this->assertTrue($authManager->checkCurrentSession());
    }

    public function testCheckSessionWhenSomeoneIsLogged(): void
    {
        $authManager = new AuthenticationManager($this->container);
        $authManager->register(new DatabaseAuth($this->container));

        $userModel = new UserModel($this->container);
        $this->container['userSession']->initialize($userModel->getById(1));

        $this->assertTrue($this->container['userSession']->isLogged());
        $this->assertTrue($authManager->checkCurrentSession());
    }

    public function testCheckSessionWhenNotValid(): void
    {
        $authManager = new AuthenticationManager($this->container);
        $authManager->register(new DatabaseAuth($this->container));

        $_SESSION['user'] = ['id' => 42, 'username' => 'test', 'role' => 'app-admin'];

        $this->assertTrue($this->container['userSession']->isLogged());
        $this->assertFalse($authManager->checkCurrentSession());
        $this->assertFalse($this->container['userSession']->isLogged());
    }

    public function testPreAuthenticationSuccessful(): void
    {
        $this->assertTrue($this->container['userModel']->update(['id' => 1, 'is_ldap_user' => 1]));

        $request = $this
            ->getMockBuilder(Request::class)
            ->setConstructorArgs([$this->container, [REVERSE_PROXY_USER_HEADER => 'admin']])
            ->onlyMethods(['isTrustedProxy'])
            ->getMock();

        $request->method('isTrustedProxy')->willReturn(true);

        $this->container['request'] = $request;
        $this->container['dispatcher']->addListener(AuthenticationManager::EVENT_SUCCESS, [$this, 'onSuccess']);
        $this->container['dispatcher']->addListener(AuthenticationManager::EVENT_FAILURE, [$this, 'onFailure']);

        $authManager = new AuthenticationManager($this->container);
        $authManager->register(new ReverseProxyAuth($this->container));

        $this->assertTrue($authManager->preAuthentication());

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
        $this->assertEquals('auth.success', $called[0]['event']);
    }

    public function testPreAuthenticationRefusesLocalUserWithSameUsername(): void
    {
        $request = $this
            ->getMockBuilder(Request::class)
            ->setConstructorArgs([$this->container, [REVERSE_PROXY_USER_HEADER => 'admin']])
            ->onlyMethods(['isTrustedProxy'])
            ->getMock();

        $request->method('isTrustedProxy')->willReturn(true);

        $this->container['request'] = $request;
        $this->container['dispatcher']->addListener(AuthenticationManager::EVENT_SUCCESS, [$this, 'onSuccess']);

        $authManager = new AuthenticationManager($this->container);
        $authManager->register(new ReverseProxyAuth($this->container));

        $this->assertFalse($authManager->preAuthentication());
        $this->assertCount(0, $this->container['dispatcher']->getCalledListeners());
        $this->assertFalse(isset($_SESSION['user']));

        $user = $this->container['userModel']->getById(1);
        $this->assertEquals(0, $user['is_ldap_user']);
    }

    public function testPreAuthenticationFailed(): void
    {
        $request = $this
            ->getMockBuilder(Request::class)
            ->setConstructorArgs([$this->container, [REVERSE_PROXY_USER_HEADER => '']])
            ->onlyMethods(['isTrustedProxy'])
            ->getMock();

        $request->method('isTrustedProxy')->willReturn(true);

        $this->container['request'] = $request;
        $this->container['dispatcher']->addListener(AuthenticationManager::EVENT_SUCCESS, [$this, 'onSuccess']);
        $this->container['dispatcher']->addListener(AuthenticationManager::EVENT_FAILURE, [$this, 'onFailure']);

        $authManager = new AuthenticationManager($this->container);
        $authManager->register(new ReverseProxyAuth($this->container));

        $this->assertFalse($authManager->preAuthentication());

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(0, $called);
    }

    public function testPasswordAuthenticationSuccessful(): void
    {
        $this->container['dispatcher']->addListener(AuthenticationManager::EVENT_SUCCESS, [$this, 'onSuccess']);
        $this->container['dispatcher']->addListener(AuthenticationManager::EVENT_FAILURE, [$this, 'onFailure']);

        $authManager = new AuthenticationManager($this->container);
        $authManager->register(new DatabaseAuth($this->container));

        $this->assertTrue($authManager->passwordAuthentication('admin', 'admin'));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
        $this->assertEquals('auth.success', $called[0]['event']);
    }

    public function testPasswordAuthenticationFailed(): void
    {
        $this->container['dispatcher']->addListener(AuthenticationManager::EVENT_SUCCESS, [$this, 'onSuccess']);
        $this->container['dispatcher']->addListener(AuthenticationManager::EVENT_FAILURE, [$this, 'onFailure']);

        $authManager = new AuthenticationManager($this->container);
        $authManager->register(new DatabaseAuth($this->container));

        $this->assertFalse($authManager->passwordAuthentication('admin', 'wrong password'));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
        $this->assertEquals('auth.failure', $called[0]['event']);
    }

    public function onSuccess($event): void
    {
        $this->assertInstanceOf(AuthSuccessEvent::class, $event);
        $this->assertTrue(in_array($event->getAuthType(), ['Database', 'ReverseProxy']));
    }

    public function onFailure($event): void
    {
        $this->assertInstanceOf(AuthFailureEvent::class, $event);
        $this->assertEquals('admin', $event->getUsername());
    }
}
