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

    public function testCustomCssEscapesClosingStyleTagInsideEmbeddedSvg(): void
    {
        $this->assertSame(
            '<style>ul > li { background: url("data:image/svg+xml,<svg><style>rect{fill:red}<\/STYLE><rect/></svg>") }</style>',
            $this->renderCustomCss('ul > li { background: url("data:image/svg+xml,<svg><style>rect{fill:red}</STYLE><rect/></svg>") }')
        );
    }

    public function testCustomCssEscapesEveryFormOfClosingStyleTag(): void
    {
        $this->assertSame(
            "<style><\\/style><\\/style\t><\\/style\n><\\/style\f><\\/style\r><\\/style ><\\/style/></style>",
            $this->renderCustomCss("</style></style\t></style\n></style\f></style\r></style ></style/>")
        );
    }

    public function testCustomCssKeepsCommentAfterComparisonOperator(): void
    {
        $css = '@media (width </* breakpoint */ 1000px) { p { color: red } }';

        $this->assertSame('<style>'.$css.'</style>', $this->renderCustomCss($css));
    }

    private function renderCustomCss(string $css): string
    {
        $configModel = new ConfigModel($this->container);
        $this->assertTrue($configModel->save(['application_stylesheet' => $css]));
        $this->container['memoryCache']->flush();

        return (new AssetHelper($this->container))->customCss();
    }
}
