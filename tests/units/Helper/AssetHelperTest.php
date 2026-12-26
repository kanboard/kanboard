<?php

declare(strict_types=1);

namespace KanboardTests\units\Helper;

use KanboardTests\units\Base;
use Kanboard\Helper\AssetHelper;
use Kanboard\Model\ConfigModel;

class AssetHelperTest extends Base
{
    public function testStylesheetUrlIsEscaped(): void
    {
        $h = new AssetHelper($this->container);
        $this->assertSame(
            '<link rel="stylesheet" href="theme.css?name=&quot;blue&quot;&amp;size=1" media="screen">',
            $h->css('theme.css?name="blue"&size=1', false)
        );
    }

    public function testCustomCss(): void
    {
        $h = new AssetHelper($this->container);
        $c = new ConfigModel($this->container);

        $this->assertEmpty($h->customCss());

        $this->assertTrue($c->save(['application_stylesheet' => 'p { color: red }']));
        $this->container['memoryCache']->flush();

        $this->assertEquals('<style>p { color: red }</style>', $h->customCss());
    }
}
