<?php

namespace KanboardTests\units\Helper;

use KanboardTests\units\Base;
use Kanboard\Helper\UrlHelper;
use Kanboard\Model\ConfigModel;
use Kanboard\Core\Http\Request;

class UrlHelperTest extends Base
{
    public function testPluginLink(): void
    {
        $h = new UrlHelper($this->container);
        $this->assertEquals(
            '<a href="?controller=a&amp;action=b&amp;d=e&amp;plugin=something" class="f" title=\'g\' target="_blank">label</a>',
            $h->link('label', 'a', 'b', ['d' => 'e', 'plugin' => 'something'], false, 'f', 'g', true)
        );
    }

    public function testPluginLinkWithRouteDefined(): void
    {
        $this->container['route']->enable();
        $this->container['route']->addRoute('/myplugin/something/:d', 'a', 'b', 'something');

        $h = new UrlHelper($this->container);
        $this->assertEquals(
            '<a href="myplugin/something/e" class="f" title=\'g\' target="_blank">label</a>',
            $h->link('label', 'a', 'b', ['d' => 'e', 'plugin' => 'something'], false, 'f', 'g', true)
        );
    }

    public function testAppLink(): void
    {
        $h = new UrlHelper($this->container);
        $this->assertEquals(
            '<a href="?controller=a&amp;action=b&amp;d=e" class="f" title=\'g\' target="_blank">label</a>',
            $h->link('label', 'a', 'b', ['d' => 'e'], false, 'f', 'g', true)
        );
    }

    public function testHref(): void
    {
        $h = new UrlHelper($this->container);
        $this->assertEquals(
            '?controller=a&amp;action=b&amp;d=e',
            $h->href('a', 'b', ['d' => 'e'])
        );
    }

    public function testTo(): void
    {
        $h = new UrlHelper($this->container);
        $this->assertEquals(
            '?controller=a&action=b&d=e',
            $h->to('a', 'b', ['d' => 'e'])
        );
    }

    public function testDir(): void
    {
        $this->container['request'] = new Request(
            $this->container,
            [
                'PHP_SELF' => '/kanboard/index.php',
                'REQUEST_METHOD' => 'GET'
            ]
        );

        $h = new UrlHelper($this->container);
        $this->assertEquals('/kanboard/', $h->dir());

        $this->container['request'] = new Request(
            $this->container,
            [
                'PHP_SELF' => '/index.php',
                'REQUEST_METHOD' => 'GET'
            ]
        );

        $h = new UrlHelper($this->container);
        $this->assertEquals('/', $h->dir());
    }

    public function testBase(): void
    {
        $h = new UrlHelper($this->container);
        $this->assertEquals('http://localhost/', $h->base());

        $c = new ConfigModel($this->container);
        $c->save(['application_url' => 'https://mykanboard/']);
        $this->container['memoryCache']->flush();

        $h = new UrlHelper($this->container);
        $this->assertEquals('https://mykanboard/', $c->get('application_url'));
        $this->assertEquals('https://mykanboard/', $h->base());
    }
}
