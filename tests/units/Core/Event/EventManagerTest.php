<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Event;

use KanboardTests\units\Base;
use Kanboard\Core\Event\EventManager;

class EventManagerTest extends Base
{
    public function testAddEvent(): void
    {
        $eventManager = new EventManager;
        $eventManager->register('my.event', 'My Event');

        $events = $eventManager->getAll();
        $this->assertArrayHasKey('my.event', $events);
        $this->assertEquals('My Event', $events['my.event']);
    }
}
