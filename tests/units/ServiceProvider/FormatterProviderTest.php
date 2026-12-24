<?php

declare(strict_types=1);

namespace KanboardTests\units\ServiceProvider;

use KanboardTests\units\Base;
use Kanboard\ServiceProvider\FormatterProvider;
use Pimple\Container;

class FormatterProviderTest extends Base
{
    public function testServiceInstance(): void
    {
        $container = new Container();
        $serviceProvider = new FormatterProvider($container);
        $serviceProvider->register($container);

        $instance1 = $container['userAutoCompleteFormatter'];
        $instance2 = $container['userAutoCompleteFormatter'];

        $this->assertNotSame($instance1, $instance2);
    }
}
