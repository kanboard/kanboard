<?php

declare(strict_types=1);

namespace KanboardTests\units\EventBuilder;

use KanboardTests\units\Base;
use Kanboard\EventBuilder\TaskFileEventBuilder;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFileModel;
use Kanboard\Event\TaskFileEvent;

class TaskFileEventBuilderTest extends Base
{
    public function testWithMissingFile(): void
    {
        $taskFileEventBuilder = new TaskFileEventBuilder($this->container);
        $taskFileEventBuilder->withFileId(42);
        $this->assertNull($taskFileEventBuilder->buildEvent());
    }

    public function testBuild(): void
    {
        $taskFileModel = new TaskFileModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskFileEventBuilder = new TaskFileEventBuilder($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertEquals(1, $taskFileModel->create(1, 'Test', '/tmp/test', 123));

        $event = $taskFileEventBuilder->withFileId(1)->buildEvent();

        $this->assertInstanceOf(TaskFileEvent::class, $event);
        $this->assertNotEmpty($event['file']);
        $this->assertNotEmpty($event['task']);
        $this->assertEquals(1, $event->getTaskId());
        $this->assertEquals(1, $event->getProjectId());
    }
}
