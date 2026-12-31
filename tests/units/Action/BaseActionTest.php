<?php

declare(strict_types=1);

namespace KanboardTests\units\Action;

use KanboardTests\units\Base;
use Kanboard\Event\GenericEvent;

class DummyAction extends \Kanboard\Action\Base
{
    public function getDescription()
    {
        return 'Dummy Action';
    }

    public function getCompatibleEvents(): array
    {
        return ['my.event'];
    }

    public function getActionRequiredParameters(): array
    {
        return ['p1' => 'Param 1'];
    }

    public function getEventRequiredParameters(): array
    {
        return ['p1', 'p2', 'p3' => ['p4']];
    }

    public function doAction(array $data): bool
    {
        return true;
    }

    public function hasRequiredCondition(array $data): bool
    {
        return $data['p1'] == $this->getParam('p1');
    }
}

class BaseActionTest extends Base
{
    public function testGetName(): void
    {
        $dummyAction = new DummyAction($this->container);
        $this->assertEquals('\\' . __NAMESPACE__ . '\\DummyAction', $dummyAction->getName());
    }

    public function testGetDescription(): void
    {
        $dummyAction = new DummyAction($this->container);
        $this->assertEquals('Dummy Action', $dummyAction->getDescription());
    }

    public function testGetActionRequiredParameters(): void
    {
        $dummyAction = new DummyAction($this->container);
        $this->assertEquals(['p1' => 'Param 1'], $dummyAction->getActionRequiredParameters());
    }

    public function testGetEventRequiredParameters(): void
    {
        $dummyAction = new DummyAction($this->container);
        $this->assertEquals(['p1', 'p2', 'p3' => ['p4']], $dummyAction->getEventRequiredParameters());
    }

    public function testGetCompatibleEvents(): void
    {
        $dummyAction = new DummyAction($this->container);
        $this->assertEquals(['my.event'], $dummyAction->getCompatibleEvents());
    }

    public function testHasRequiredCondition(): void
    {
        $dummyAction = new DummyAction($this->container);
        $dummyAction->setParam('p1', 123);
        $this->assertTrue($dummyAction->hasRequiredCondition(['p1' => 123]));
        $this->assertFalse($dummyAction->hasRequiredCondition(['p1' => 456]));
    }

    public function testProjectId(): void
    {
        $dummyAction = new DummyAction($this->container);
        $this->assertInstanceOf(__NAMESPACE__ . '\\DummyAction', $dummyAction->setProjectId(123));
        $this->assertEquals(123, $dummyAction->getProjectId());
    }

    public function testParam(): void
    {
        $dummyAction = new DummyAction($this->container);
        $this->assertInstanceOf(__NAMESPACE__ . '\\DummyAction', $dummyAction->setParam('p1', 123));
        $this->assertEquals(123, $dummyAction->getParam('p1'));
    }

    public function testHasCompatibleEvents(): void
    {
        $dummyAction = new DummyAction($this->container);
        $this->assertTrue($dummyAction->hasCompatibleEvent('my.event'));
        $this->assertFalse($dummyAction->hasCompatibleEvent('foobar'));
    }

    public function testHasRequiredProject(): void
    {
        $dummyAction = new DummyAction($this->container);
        $dummyAction->setProjectId(1234);

        $this->assertTrue($dummyAction->hasRequiredProject(['project_id' => 1234]));
        $this->assertFalse($dummyAction->hasRequiredProject(['project_id' => 1]));
        $this->assertFalse($dummyAction->hasRequiredProject([]));
    }

    public function testHasRequiredParameters(): void
    {
        $dummyAction = new DummyAction($this->container);
        $dummyAction->setProjectId(1234);

        $this->assertTrue($dummyAction->hasRequiredParameters(['p1' => 12, 'p2' => 34, 'p3' => ['p4' => 'foobar']]));
        $this->assertFalse($dummyAction->hasRequiredParameters(['p1' => 12]));
        $this->assertFalse($dummyAction->hasRequiredParameters([]));
    }

    public function testAddEvent(): void
    {
        $dummyAction = new DummyAction($this->container);
        $dummyAction->addEvent('foobar', 'FooBar');
        $dummyAction->addEvent('my.event', 'My Event Overrided');

        $events = $dummyAction->getEvents();
        $this->assertCount(2, $events);
        $this->assertEquals(['my.event', 'foobar'], $events);
    }

    public function testExecuteOnlyOnce(): void
    {
        $dummyAction = new DummyAction($this->container);
        $dummyAction->setProjectId(1234);
        $dummyAction->setParam('p1', 'something');
        $dummyAction->addEvent('foobar', 'FooBar');

        $event = new GenericEvent(['project_id' => 1234, 'p1' => 'something', 'p2' => 'abc', 'p3' => ['p4' => 'a']]);

        $this->assertTrue($dummyAction->execute($event, 'foobar'));
        $this->assertFalse($dummyAction->execute($event, 'foobar'));
    }

    public function testExecuteSameActionSeveralTimesWithDifferentEvents(): void
    {
        $dummyAction = new DummyAction($this->container);
        $dummyAction->setProjectId(1234);
        $dummyAction->setParam('p1', 'something');
        $dummyAction->addEvent('foobar', 'FooBar');

        $event1 = new GenericEvent(['project_id' => 1234, 'p1' => 'something', 'p2' => 'abc', 'p3' => ['p4' => 'a']]);
        $event2 = new GenericEvent(['project_id' => 1234, 'p1' => 'something', 'p2' => 'abc', 'p3' => ['p4' => 'b']]);

        $this->assertTrue($dummyAction->execute($event1, 'foobar'));
        $this->assertTrue($dummyAction->execute($event2, 'foobar'));
    }
}
