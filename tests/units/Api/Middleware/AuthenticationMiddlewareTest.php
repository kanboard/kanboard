<?php

declare(strict_types=1);

namespace KanboardTests\units\Api\Middleware;

use JsonRPC\Exception\AuthenticationFailureException;
use Kanboard\Api\Middleware\AuthenticationMiddleware;
use Kanboard\Model\ConfigModel;
use KanboardTests\units\Base;

class AuthenticationMiddlewareTest extends Base
{
    public function testAppAuthenticationWithValidToken(): void
    {
        $configModel = new ConfigModel($this->container);
        $middleware = new AuthenticationMiddleware($this->container);

        $middleware->execute('jsonrpc', $configModel->getOption('api_token'), 'getVersion');
        $this->addToAssertionCount(1);
    }

    public function testAppAuthenticationWithWrongToken(): void
    {
        $middleware = new AuthenticationMiddleware($this->container);

        $this->expectException(AuthenticationFailureException::class);
        $middleware->execute('jsonrpc', 'wrong', 'getVersion');
    }

    public function testAppAuthenticationIsRefusedWhenTokenIsEmpty(): void
    {
        $configModel = new ConfigModel($this->container);
        $this->assertTrue($configModel->save(['api_token' => '']));
        $middleware = new AuthenticationMiddleware($this->container);

        $this->expectException(AuthenticationFailureException::class);
        $middleware->execute('jsonrpc', '', 'getVersion');
    }
}
