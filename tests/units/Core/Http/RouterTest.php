<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Http;

use KanboardTests\units\Base;
use Kanboard\Core\Http\Route;
use Kanboard\Core\Http\Router;
use Kanboard\Core\Http\Request;

class RouterTest extends Base
{
    public function testSanitize(): void
    {
        $dispatcher = new Router($this->container);

        $this->assertEquals('PloP', $dispatcher->sanitize('PloP', 'default'));
        $this->assertEquals('default', $dispatcher->sanitize('', 'default'));
        $this->assertEquals('default', $dispatcher->sanitize('123-AB', 'default'));
        $this->assertEquals('default', $dispatcher->sanitize('R&D', 'default'));
        $this->assertEquals('Test123', $dispatcher->sanitize('Test123', 'default'));
        $this->assertEquals('Test_123', $dispatcher->sanitize('Test_123', 'default'));
        $this->assertEquals('userImport', $dispatcher->sanitize('userImport', 'default'));
    }

    public function testGetPathWithFolder(): void
    {
        $router = new Router($this->container);
        $this->container['request'] = new Request($this->container, ['SCRIPT_NAME' => '/index.php', 'REQUEST_URI' => '/a/b/c', 'REQUEST_METHOD' => 'GET']);
        $this->assertEquals('a/b/c', $router->getPath());
    }

    public function testGetPathWithQueryString(): void
    {
        $router = new Router($this->container);
        $this->container['request'] = new Request($this->container, ['SCRIPT_NAME' => '/index.php', 'REQUEST_URI' => '/a/b/something?test=a', 'QUERY_STRING' => 'test=a', 'REQUEST_METHOD' => 'GET']);
        $this->assertEquals('a/b/something', $router->getPath());
    }

    public function testGetPathWithSubFolderAndQueryString(): void
    {
        $router = new Router($this->container);
        $this->container['request'] = new Request($this->container, ['SCRIPT_NAME' => '/a/index.php', 'REQUEST_URI' => '/a/b/something?test=a', 'QUERY_STRING' => 'test=a', 'REQUEST_METHOD' => 'GET']);
        $this->assertEquals('b/something', $router->getPath());
    }

    public function testDispatcherWithNoUrlRewrite(): void
    {
        $this->container['request'] = new Request(
            $this->container,
            [
                'SCRIPT_NAME' => '/kanboard/index.php',
                'REQUEST_URI' => '/kanboard/?controller=FakeController&action=myAction&myvar=value1',
                'QUERY_STRING' => 'controller=FakeController&action=myAction&myvar=value1',
                'REQUEST_METHOD' => 'GET'
            ],
            [
                'controller' => 'FakeController',
                'action' => 'myAction',
                'myvar' => 'value1',
            ]
        );

        $dispatcher = new Router($this->container);
        $dispatcher->dispatch();

        $this->assertEquals('FakeController', $dispatcher->getController());
        $this->assertEquals('myAction', $dispatcher->getAction());
        $this->assertEquals('', $dispatcher->getPlugin());
        $this->assertEquals('value1', $this->container['request']->getStringParam('myvar'));
    }

    public function testDispatcherWithNoUrlRewriteAndPlugin(): void
    {
        $this->container['request'] = new Request(
            $this->container,
            [
                'SCRIPT_NAME' => '/kanboard/index.php',
                'REQUEST_URI' => '/kanboard/?controller=FakeController&action=myAction&myvar=value1&plugin=myplugin',
                'QUERY_STRING' => 'controller=FakeController&action=myAction&myvar=value1&plugin=myplugin',
                'REQUEST_METHOD' => 'GET'
            ],
            [
                'controller' => 'FakeController',
                'action' => 'myAction',
                'myvar' => 'value1',
                'plugin' => 'myplugin',
            ]
        );

        $dispatcher = new Router($this->container);
        $dispatcher->dispatch();

        $this->assertEquals('FakeController', $dispatcher->getController());
        $this->assertEquals('myAction', $dispatcher->getAction());
        $this->assertEquals('Myplugin', $dispatcher->getPlugin());
        $this->assertEquals('value1', $this->container['request']->getStringParam('myvar'));
    }

    public function testDispatcherWithUrlRewrite(): void
    {
        $this->container['request'] = new Request(
            $this->container,
            [
                'SCRIPT_NAME' => '/kanboard/index.php',
                'REQUEST_URI' => '/kanboard/my/route/123?myvar=value1',
                'QUERY_STRING' => 'myvar=value1',
                'REQUEST_METHOD' => 'GET'
            ],
            [
                'myvar' => 'value1',
            ]
        );

        $this->container['route'] = new Route($this->container);
        $this->container['route']->enable();
        $this->container['route']->addRoute('/my/route/:param', 'FakeController', 'myAction');

        $dispatcher = new Router($this->container);
        $dispatcher->dispatch();

        $this->assertEquals('FakeController', $dispatcher->getController());
        $this->assertEquals('myAction', $dispatcher->getAction());
        $this->assertEquals('', $dispatcher->getPlugin());
        $this->assertEquals('value1', $this->container['request']->getStringParam('myvar'));
        $this->assertEquals('123', $this->container['request']->getStringParam('param'));
    }

    public function testDispatcherWithUrlRewriteWithPlugin(): void
    {
        $this->container['request'] = new Request(
            $this->container,
            [
                'SCRIPT_NAME' => '/kanboard/index.php',
                'REQUEST_URI' => '/kanboard/my/plugin/route/123?myvar=value1',
                'QUERY_STRING' => 'myvar=value1',
                'REQUEST_METHOD' => 'GET'
            ],
            [
                'myvar' => 'value1',
            ]
        );

        $this->container['route'] = new Route($this->container);
        $this->container['route']->enable();
        $this->container['route']->addRoute('/my/plugin/route/:param', 'fakeController', 'myAction', 'Myplugin');

        $dispatcher = new Router($this->container);
        $dispatcher->dispatch();

        $this->assertEquals('FakeController', $dispatcher->getController());
        $this->assertEquals('myAction', $dispatcher->getAction());
        $this->assertEquals('Myplugin', $dispatcher->getPlugin());
        $this->assertEquals('value1', $this->container['request']->getStringParam('myvar'));
        $this->assertEquals('123', $this->container['request']->getStringParam('param'));
    }
}
