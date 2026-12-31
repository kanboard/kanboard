<?php

declare(strict_types=1);

namespace KanboardTests\units\Helper;

use KanboardTests\units\Base;
use Kanboard\Helper\HookHelper;
use Kanboard\Core\Template;
use Kanboard\Helper\AssetHelper;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class HookHelperTest extends Base
{
    public function testAttachCallable(): void
    {
        $this->container['template'] = $this
            ->getMockBuilder(Template::class)
            ->setConstructorArgs([$this->container['helper']])
            ->onlyMethods(['render'])
            ->getMock();

        $this->container['template']
            ->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('tpl1'),
                $this->equalTo(['k0' => 'v0', 'k1' => 'v1'])
            )
            ->willReturn('tpl1_content');

        $hookHelper = new HookHelper($this->container);
        $hookHelper->attachCallable('test', 'tpl1', function (): array {
            return [
                'k1' => 'v1',
            ];
        });

        $this->assertEquals('tpl1_content', $hookHelper->render('test', ['k0' => 'v0']));
    }

    public function testAttachCallableWithNoResult(): void
    {
        $this->container['template'] = $this
            ->getMockBuilder(Template::class)
            ->setConstructorArgs([$this->container['helper']])
            ->onlyMethods(['render'])
            ->getMock();

        $this->container['template']
            ->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('tpl1'),
                $this->equalTo(['k0' => 'v0'])
            )
            ->willReturn('tpl1_content');

        $hookHelper = new HookHelper($this->container);
        $hookHelper->attachCallable('test', 'tpl1', function (): void {
        });

        $this->assertEquals('tpl1_content', $hookHelper->render('test', ['k0' => 'v0']));
    }

    public function testAttachLocalVariables(): void
    {
        $this->container['template'] = $this
            ->getMockBuilder(Template::class)
            ->setConstructorArgs([$this->container['helper']])
            ->onlyMethods(['render'])
            ->getMock();

        $this->container['template']
            ->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('tpl1'),
                $this->equalTo(['k0' => 'v0', 'k1' => 'v1'])
            )
            ->willReturn('tpl1_content');

        $hookHelper = new HookHelper($this->container);
        $hookHelper->attach('test', 'tpl1', ['k1' => 'v1']);
        $this->assertEquals('tpl1_content', $hookHelper->render('test', ['k0' => 'v0']));
    }

    public function testMultipleHooks(): void
    {
        $this->container['template'] = $this
            ->getMockBuilder(Template::class)
            ->setConstructorArgs([$this->container['helper']])
            ->onlyMethods(['render'])
            ->getMock();

        $this->container['template']
            ->method('render')
            ->willReturnMap([
                ['tpl1', [], 'tpl1_content'],
                ['tpl2', [], 'tpl2_content'],
            ]);

        $hookHelper = new HookHelper($this->container);
        $hookHelper->attach('test', 'tpl1');
        $hookHelper->attach('test', 'tpl2');
        $this->assertEquals('tpl1_contenttpl2_content', $hookHelper->render('test'));
    }

    public function testAssetHooks(): void
    {
        $this->container['helper']->asset = $this
            ->getMockBuilder(AssetHelper::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['css', 'js'])
            ->getMock();

        $this->container['helper']
            ->asset
            ->expects($this->once())
            ->method('css')
            ->with(
                $this->equalTo('skin.css')
            )
            ->willReturn('<link rel="stylesheet" href="skin.css"></link>');

        $this->container['helper']
            ->asset
            ->expects($this->once())
            ->method('js')
            ->with(
                $this->equalTo('skin.js')
            )
            ->willReturn('<script src="skin.js"></script>');

        $hookHelper = new HookHelper($this->container);
        $hookHelper->attach('test1', 'skin.css');
        $hookHelper->attach('test2', 'skin.js');

        $this->assertStringContainsString('<link rel="stylesheet" href="skin.css"></link>', $hookHelper->asset('css', 'test1'));
        $this->assertStringContainsString('<script src="skin.js"></script>', $hookHelper->asset('js', 'test2'));
    }
}
