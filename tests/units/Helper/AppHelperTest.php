<?php

declare(strict_types=1);

namespace KanboardTests\units\Helper;

use KanboardTests\units\Base;
use Kanboard\Core\Session\FlashMessage;
use Kanboard\Helper\AppHelper;

class AppHelperTest extends Base
{
    public function testJsLang(): void
    {
        $h = new AppHelper($this->container);
        $this->assertEquals('en', $h->jsLang());
    }

    public function testIsRtlLanguage(): void
    {
        $h = new AppHelper($this->container);
        $this->assertFalse($h->isRtlLanguage());
    }

    public function testTimezone(): void
    {
        $h = new AppHelper($this->container);
        $this->assertEquals('UTC', $h->getTimezone());
    }

    public function testFlashMessage(): void
    {
        $h = new AppHelper($this->container);
        $f = new FlashMessage($this->container);

        $this->assertEmpty($h->flashMessage());

        $f->success('test & test');
        $this->assertEquals('<div class="alert alert-success alert-fade-out">test &amp; test</div>', $h->flashMessage());
        $this->assertEmpty($h->flashMessage());

        $f->failure('test & test');
        $this->assertEquals('<div class="alert alert-error">test &amp; test</div>', $h->flashMessage());
        $this->assertEmpty($h->flashMessage());
    }

    public function testComponentDoesNotAllowJsonInjectionThroughHtmlEntities(): void
    {
        $h = new AppHelper($this->container);
        $maliciousName = 'Bob&#34;},&#34;replace&#34;:&#34;http://evil.example&#34;,&#34;z&#34;:{&#34;a&#34;:&#34;';
        $html = $h->component('select-dropdown-autocomplete', [
            'name' => 'user_id',
            'items' => [2 => $maliciousName, 3 => 'colleague', 4 => htmlspecialchars($maliciousName, ENT_QUOTES, 'UTF-8')],
            'defaultValue' => 2,
        ]);

        $this->assertSame(1, preg_match('/data-params=\'(.*)\'/', $html, $matches));
        $this->assertStringNotContainsString('&', $matches[1]);
        $this->assertStringNotContainsString('\'', $matches[1]);

        $options = json_decode(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);

        $this->assertIsArray($options);
        $this->assertArrayNotHasKey('replace', $options);
        $this->assertArrayNotHasKey('z', $options);
        $this->assertSame('Bob"},"replace":"http://evil.example","z":{"a":"', $options['items'][2]);
        $this->assertSame('colleague', $options['items'][3]);
        $this->assertSame($maliciousName, $options['items'][4]);
    }

    public function testComponentDecodesHtmlEscapedParams(): void
    {
        $h = new AppHelper($this->container);
        $html = $h->component('submit-buttons', [
            'submitLabel' => t('Save "%s"', "l'adresse"),
            'url' => $this->container['helper']->url->href('ConfigController', 'save', ['plugin' => 'Example']),
        ]);

        $this->assertSame(1, preg_match('/data-params=\'(.*)\'/', $html, $matches));

        $options = json_decode(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);

        $this->assertSame('Save "l\'adresse"', $options['submitLabel']);
        $this->assertSame('?controller=ConfigController&action=save&plugin=Example', $options['url']);
    }

    public function testComponentDecodesHtmlEscapedKeys(): void
    {
        $h = new AppHelper($this->container);
        $role = 'Research &amp; Sales';
        $html = $h->component('project-select-role', [
            'roles' => ['project-manager' => 'Project Manager', $role => $role],
            'role' => $role,
        ]);

        $this->assertSame(1, preg_match('/data-params=\'(.*)\'/', $html, $matches));

        $options = json_decode(html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);

        $this->assertSame(['project-manager' => 'Project Manager', 'Research & Sales' => 'Research & Sales'], $options['roles']);
        $this->assertSame('Research & Sales', $options['role']);
    }
}
