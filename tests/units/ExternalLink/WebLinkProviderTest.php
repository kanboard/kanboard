<?php

declare(strict_types=1);

namespace KanboardTests\units\ExternalLink;

use KanboardTests\units\Base;
use Kanboard\ExternalLink\WebLinkProvider;
use Kanboard\ExternalLink\WebLink;

class WebLinkProviderTest extends Base
{
    public function testGetName(): void
    {
        $webLinkProvider = new WebLinkProvider($this->container);
        $this->assertEquals('Web Link', $webLinkProvider->getName());
    }

    public function testGetType(): void
    {
        $webLinkProvider = new WebLinkProvider($this->container);
        $this->assertEquals('weblink', $webLinkProvider->getType());
    }

    public function testGetDependencies(): void
    {
        $webLinkProvider = new WebLinkProvider($this->container);
        $this->assertEquals(['related' => 'Related'], $webLinkProvider->getDependencies());
    }

    public function testMatch(): void
    {
        $webLinkProvider = new WebLinkProvider($this->container);

        $webLinkProvider->setUserTextInput('https://kanboard.org/');
        $this->assertTrue($webLinkProvider->match());

        $webLinkProvider->setUserTextInput('https://kanboard.org/mypage');
        $this->assertTrue($webLinkProvider->match());

        $webLinkProvider->setUserTextInput('  https://kanboard.org/ ');
        $this->assertTrue($webLinkProvider->match());

        $webLinkProvider->setUserTextInput('http:// invalid url');
        $this->assertFalse($webLinkProvider->match());

        $webLinkProvider->setUserTextInput('');
        $this->assertFalse($webLinkProvider->match());
    }

    public function testGetLink(): void
    {
        $webLinkProvider = new WebLinkProvider($this->container);
        $this->assertInstanceOf(WebLink::class, $webLinkProvider->getLink());
    }
}
