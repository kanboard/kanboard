<?php

namespace KanboardTests\units\Core\ExternalTask;

use KanboardTests\units\Base;
use Kanboard\Core\ExternalTask\ExternalTaskManager;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class ExternalTaskManagerTest extends Base
{
    public function testProviderNotFound(): void
    {
        $this->expectException('Kanboard\Core\ExternalTask\ProviderNotFoundException');

        $manager = new ExternalTaskManager();
        $manager->getProvider('foobar');
    }

    public function testRegister(): void
    {
        $provider = $this->getMockBuilder('Kanboard\Core\ExternalTask\ExternalTaskProviderInterface')->getMock();
        $provider->method('getName')->willReturn('MyProvider');

        $manager = new ExternalTaskManager();
        $manager->register($provider);

        $this->assertInstanceOf('Kanboard\Core\ExternalTask\ExternalTaskProviderInterface', $manager->getProvider('MyProvider'));
    }

    public function testGetList(): void
    {
        $provider1 = $this->getMockBuilder('Kanboard\Core\ExternalTask\ExternalTaskProviderInterface')->getMock();
        $provider1->method('getName')->willReturn('MyProvider1');

        $provider2 = $this->getMockBuilder('Kanboard\Core\ExternalTask\ExternalTaskProviderInterface')->getMock();
        $provider2->method('getName')->willReturn('MyProvider2');

        $manager = new ExternalTaskManager();
        $manager->register($provider1);
        $manager->register($provider2);
        $providers = $manager->getProvidersList();

        $expected = ['MyProvider1' => 'MyProvider1', 'MyProvider2' => 'MyProvider2'];
        $this->assertEquals($expected, $providers);
    }

    public function testGetProviderListWithNoProviders(): void
    {
        $manager = new ExternalTaskManager();
        $this->assertSame([], $manager->getProvidersList());
    }
}
