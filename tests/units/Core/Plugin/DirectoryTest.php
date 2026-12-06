<?php

namespace KanboardTests\units\Core\Plugin;

use KanboardTests\units\Base;
use Kanboard\Core\Plugin\Directory;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class DirectoryTest extends Base
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->container['httpClient'] = $this
            ->getMockBuilder('\Kanboard\Core\Http\Client')
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('get', 'getJson', 'postJson', 'postJsonAsync', 'postForm', 'postFormAsync'))
            ->getMock();
    }

    public function testIsCompatible()
    {
        $pluginDirectory = new Directory($this->container);
        $this->assertFalse($pluginDirectory->isCompatible(array('compatible_version' => '1.0.29'), '1.0.28'));
        $this->assertTrue($pluginDirectory->isCompatible(array('compatible_version' => '1.0.28'), '1.0.28'));
        $this->assertTrue($pluginDirectory->isCompatible(array('compatible_version' => '1.0.28'), 'master.1234'));
        $this->assertTrue($pluginDirectory->isCompatible(array('compatible_version' => '>=1.0.32'), 'master'));
        $this->assertTrue($pluginDirectory->isCompatible(array('compatible_version' => '>=1.0.32'), '1.0.32'));
        $this->assertTrue($pluginDirectory->isCompatible(array('compatible_version' => '>=1.0.32'), '1.0.33'));
        $this->assertTrue($pluginDirectory->isCompatible(array('compatible_version' => '>1.0.32'), '1.0.33'));
        $this->assertFalse($pluginDirectory->isCompatible(array('compatible_version' => '>1.0.32'), '1.0.32'));
    }

    public function testGetAvailablePlugins()
    {
        $plugins = array(
            array(
                'title' => 'Plugin A',
                'compatible_version' => '>=1.0.30',
                'remote_install' => true,
            ),
            array(
                'title' => 'Plugin B',
                'compatible_version' => '>=1.0.29',
                'remote_install' => false,
            ),
        );

        $this->container['httpClient']
            ->expects($this->once())
            ->method('getJson')
            ->with('api_url')
            ->willReturn($plugins);

        $pluginDirectory = new Directory($this->container);
        $availablePlugins = $pluginDirectory->getAvailablePlugins('api_url');

        $this->assertCount(1, $availablePlugins);
        $this->assertEquals('Plugin A', $availablePlugins[0]['title']);
    }

    public function testIsAvailableArchiveUrl()
    {
        $plugins = array(
            'PluginA' => array(
                'compatible_version' => '>=1.0.30',
                'remote_install' => true,
                'download' => 'https://example.org/PluginA-1.0.0.zip',
            ),
            'PluginB' => array(
                'compatible_version' => '>=1.0.30',
                'remote_install' => false,
                'download' => 'https://example.org/PluginB-1.0.0.zip',
            ),
        );

        $this->container['httpClient']
            ->expects($this->exactly(4))
            ->method('getJson')
            ->with('api_url')
            ->willReturn($plugins);

        $pluginDirectory = new Directory($this->container);
        $this->assertTrue($pluginDirectory->isAvailableArchiveUrl('https://example.org/PluginA-1.0.0.zip', 'api_url'));
        $this->assertFalse($pluginDirectory->isAvailableArchiveUrl('https://example.org/PluginB-1.0.0.zip', 'api_url'));
        $this->assertFalse($pluginDirectory->isAvailableArchiveUrl('http://169.254.169.254/latest/meta-data/', 'api_url'));
        $this->assertFalse($pluginDirectory->isAvailableArchiveUrl('', 'api_url'));
    }
}
