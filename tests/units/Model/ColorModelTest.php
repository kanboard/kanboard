<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\ColorModel;
use Kanboard\Model\ConfigModel;

class ColorModelTest extends Base
{
    public function testFind(): void
    {
        $colorModel = new ColorModel($this->container);
        $this->assertEquals('yellow', $colorModel->find('yellow'));
        $this->assertEquals('yellow', $colorModel->find('Yellow'));
        $this->assertEquals('dark_grey', $colorModel->find('Dark Grey'));
        $this->assertEquals('dark_grey', $colorModel->find('dark_grey'));
    }

    public function testGetColorProperties(): void
    {
        $colorModel = new ColorModel($this->container);
        $expected = [
            'name' => 'Light Green',
            'background' => '#dcedc8',
            'border' => '#689f38',
        ];

        $this->assertEquals($expected, $colorModel->getColorProperties('light_green'));

        $expected = [
            'name' => 'Yellow',
            'background' => 'rgb(245, 247, 196)',
            'border' => 'rgb(223, 227, 45)',
        ];

        $this->assertEquals($expected, $colorModel->getColorProperties('foobar'));
    }

    public function testGetList(): void
    {
        $colorModel = new ColorModel($this->container);

        $colors = $colorModel->getList();
        $this->assertCount(16, $colors);
        $this->assertEquals('Yellow', $colors['yellow']);

        $colors = $colorModel->getList(true);
        $this->assertCount(17, $colors);
        $this->assertEquals('All colors', $colors['']);
        $this->assertEquals('Yellow', $colors['yellow']);
    }

    public function testGetDefaultColor(): void
    {
        $colorModel = new ColorModel($this->container);
        $configModel = new ConfigModel($this->container);

        $this->assertEquals('yellow', $colorModel->getDefaultColor());

        $this->container['memoryCache']->flush();
        $this->assertTrue($configModel->save(['default_color' => 'red']));
        $this->assertEquals('red', $colorModel->getDefaultColor());
    }

    public function testGetDefaultColors(): void
    {
        $colorModel = new ColorModel($this->container);

        $colors = $colorModel->getDefaultColors();
        $this->assertCount(16, $colors);
    }

    public function testGetBorderColor(): void
    {
        $colorModel = new ColorModel($this->container);
        $this->assertEquals('rgb(74, 227, 113)', $colorModel->getBorderColor('green'));
    }

    public function testGetBackgroundColor(): void
    {
        $colorModel = new ColorModel($this->container);
        $this->assertEquals('rgb(189, 244, 203)', $colorModel->getBackgroundColor('green'));
    }

    public function testGetCss(): void
    {
        $colorModel = new ColorModel($this->container);
        $css = $colorModel->getCss();

        $this->assertStringStartsWith('.task-board.color-yellow', $css);
    }
}
