<?php

declare(strict_types=1);

namespace KanboardTests\units\Template;

use Kanboard\Core\Http\Request;
use KanboardTests\units\Base;

class LoginTemplateTest extends Base
{
    public function testLoginUrlsUseTheEscapedScriptDirectory(): void
    {
        $this->container['request'] = new Request($this->container, [
            'REQUEST_METHOD' => 'GET',
            'SCRIPT_NAME' => '/R&D/index.php',
            'PHP_SELF' => '/R&D/index.php/extra/path',
            'PATH_INFO' => '/extra/path',
        ]);

        $html = $this->container['helper']->layout->app('auth/index', [
            'values' => [],
            'errors' => [],
            'no_layout' => true,
            'title' => 'Login',
        ]);

        $this->assertStringNotContainsString('/extra/', $html);
        $this->assertStringNotContainsString('/R&D/', $html);
        $this->assertStringContainsString('href="/R&amp;D/assets/css/vendor.min.css?', $html);
        $this->assertStringContainsString('src="/R&amp;D/assets/js/app.min.js?', $html);
        $this->assertStringContainsString('href="/R&amp;D/assets/img/favicon.png"', $html);
        $this->assertStringContainsString('action="/R&amp;D/?controller=AuthController&amp;action=check"', $html);
    }
}
