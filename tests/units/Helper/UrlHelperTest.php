<?php

declare(strict_types=1);

namespace KanboardTests\units\Helper;

use KanboardTests\units\Base;
use Kanboard\Helper\UrlHelper;
use Kanboard\Model\ConfigModel;
use Kanboard\Core\Http\Request;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\TestWith;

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

    public function testOnlyHtmlUrlsAreEscaped(): void
    {
        $this->container['request'] = new Request($this->container, [
            'REQUEST_METHOD' => 'GET',
            'SCRIPT_NAME' => '/R&D/index.php',
        ]);

        $h = new UrlHelper($this->container);
        $this->assertSame('/R&D/', $h->dir());
        $this->assertSame('/R&D/?controller=a&action=b#part"1', $h->to('a', 'b', [], 'part"1'));
        $this->assertSame('/R&amp;D/?controller=a&amp;action=b#part&quot;1', $h->href('a', 'b', [], false, 'part"1'));
    }

    #[TestWith(['/index.php', '/'])]
    #[TestWith(['/kanboard/index.php', '/kanboard/'])]
    #[TestWith(['/apps/kanboard/index.php', '/apps/kanboard/'])]
    #[TestWith(['\\apps\\kanboard\\index.php', '/apps/kanboard/'])]
    #[TestWith(['///apps//kanboard/index.php', '/apps/kanboard/'])]
    public function testDirIgnoresPathInfo(string $scriptName, string $expected): void
    {
        $this->container['request'] = new Request($this->container, [
            'REQUEST_METHOD' => 'GET',
            'SCRIPT_NAME' => $scriptName,
            'PHP_SELF' => $scriptName.'/extra/path',
            'PATH_INFO' => '/extra/path',
        ]);

        $this->assertSame($expected, $this->container['helper']->url->dir());
    }

    public function testDirWithoutScriptName(): void
    {
        $this->container['request'] = new Request($this->container, [
            'REQUEST_METHOD' => 'GET',
            'PHP_SELF' => '/index.php/extra/path',
        ]);

        $this->assertSame('/', $this->container['helper']->url->dir());
    }

    public function testDirWithoutHttpRequest(): void
    {
        $this->container['request'] = new Request($this->container, ['SCRIPT_NAME' => '/kanboard/cli']);
        $this->assertSame('', $this->container['helper']->url->dir());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDirUsesConfiguredUrl(): void
    {
        define('KANBOARD_URL', 'https://example.org/board/');
        $this->container['request'] = new Request($this->container, [
            'REQUEST_METHOD' => 'GET',
            'SCRIPT_NAME' => '/index.php',
        ]);

        $this->assertSame('/board/', $this->container['helper']->url->dir());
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
