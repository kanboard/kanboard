<?php

declare(strict_types=1);

namespace KanboardTests\units\EventBuilder;

use KanboardTests\units\Base;
use Kanboard\EventBuilder\TaskEventBuilder;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Event\TaskEvent;

class TaskEventBuilderTest extends Base
{
    public function testWithMissingTask(): void
    {
        $taskEventBuilder = new TaskEventBuilder($this->container);
        $taskEventBuilder->withTaskId(42);
        $this->assertNull($taskEventBuilder->buildEvent());
    }

    public function testBuildWithTask(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskEventBuilder = new TaskEventBuilder($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'before', 'project_id' => 1]));

        $event = $taskEventBuilder
            ->withTaskId(1)
            ->withTask(['title' => 'before'])
            ->withChanges(['title' => 'after'])
            ->buildEvent();

        $this->assertInstanceOf(TaskEvent::class, $event);
        $this->assertNotEmpty($event['task']);
        $this->assertEquals(1, $event['task_id']);
        $this->assertEquals(1, $event->getTaskId());
        $this->assertEquals(1, $event->getProjectId());
        $this->assertEquals(['title' => 'after'], $event['changes']);
    }

    public function testBuildWithoutChanges(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskEventBuilder = new TaskEventBuilder($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));

        $event = $taskEventBuilder->withTaskId(1)->buildEvent();

        $this->assertInstanceOf(TaskEvent::class, $event);
        $this->assertNotEmpty($event['task']);
        $this->assertEquals(1, $event['task_id']);
        $this->assertArrayNotHasKey('changes', $event);
    }

    public function testBuildWithChanges(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskEventBuilder = new TaskEventBuilder($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));

        $event = $taskEventBuilder
            ->withTaskId(1)
            ->withChanges(['title' => 'new title'])
            ->buildEvent();

        $this->assertInstanceOf(TaskEvent::class, $event);
        $this->assertNotEmpty($event['task']);
        $this->assertNotEmpty($event['changes']);
        $this->assertEquals('new title', $event['changes']['title']);
    }

    public function testBuildWithChangesAndValues(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskEventBuilder = new TaskEventBuilder($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));

        $event = $taskEventBuilder
            ->withTaskId(1)
            ->withChanges(['title' => 'new title', 'project_id' => 1])
            ->withValues(['key' => 'value'])
            ->buildEvent();

        $this->assertInstanceOf(TaskEvent::class, $event);
        $this->assertNotEmpty($event['task']);
        $this->assertNotEmpty($event['changes']);
        $this->assertNotEmpty($event['key']);
        $this->assertEquals('value', $event['key']);

        $this->assertCount(1, $event['changes']);
        $this->assertEquals('new title', $event['changes']['title']);
    }

    public function testBuildWithTags(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskEventBuilder = new TaskEventBuilder($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create([
            'title' => 'test',
            'project_id' => 1,
            'tags' => ['tag1', 'tag2'],
        ]));

        $expectedTags = [
            ['id' => 1, 'name' => 'tag1', 'color_id' => null],
            ['id' => 2, 'name' => 'tag2', 'color_id' => null],
        ];

        $event = $taskEventBuilder->withTaskId(1)->buildEvent();
        $this->assertArrayHasKey('tags', $event['task']);
        $this->assertTagRows($expectedTags, $event['task']['tags']);

        // The tags at the time of the change, the task can be modified again before a queued event is built
        $changedTags = [['id' => 1, 'name' => 'tag1', 'color_id' => null]];

        $event = $taskEventBuilder
            ->withTaskId(1)
            ->withChanges(['tags' => $changedTags])
            ->buildEvent();

        $this->assertTagRows($expectedTags, $event['task']['tags']);
        $this->assertSame($changedTags, $event['changes']['tags']);
    }

    private function assertTagRows(array $expectedTags, array $actualTags): void
    {
        usort($expectedTags, function (array $left, array $right): int {
            return $left['id'] <=> $right['id'];
        });
        usort($actualTags, function (array $left, array $right): int {
            return $left['id'] <=> $right['id'];
        });

        $this->assertEquals($expectedTags, $actualTags);
    }
}
