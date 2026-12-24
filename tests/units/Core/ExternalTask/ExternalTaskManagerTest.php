<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\ExternalTask;

use KanboardTests\units\Base;
use Kanboard\Core\ExternalTask\ExternalTaskManager;
use Kanboard\Core\ExternalTask\ExternalTaskProviderInterface;
use Kanboard\Core\ExternalTask\ProviderNotFoundException;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class ExternalTaskManagerTest extends Base
{
    public function testProviderNotFound(): void
    {
        $this->expectException(ProviderNotFoundException::class);

        $manager = new ExternalTaskManager();
        $manager->getProvider('foobar');
    }

    public function testRegister(): void
    {
        $provider = $this->getMockBuilder(ExternalTaskProviderInterface::class)->getMock();
        $provider->method('getName')->willReturn('MyProvider');

        $manager = new ExternalTaskManager();
        $manager->register($provider);

        $this->assertInstanceOf(ExternalTaskProviderInterface::class, $manager->getProvider('MyProvider'));
    }

    public function testGetList(): void
    {
        $provider1 = $this->getMockBuilder(ExternalTaskProviderInterface::class)->getMock();
        $provider1->method('getName')->willReturn('MyProvider1');

        $provider2 = $this->getMockBuilder(ExternalTaskProviderInterface::class)->getMock();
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
