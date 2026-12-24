<?php

declare(strict_types=1);

namespace KanboardTests\units\EventBuilder;

use KanboardTests\units\Base;
use Kanboard\EventBuilder\ProjectFileEventBuilder;
use Kanboard\Model\ProjectFileModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Event\ProjectFileEvent;

class ProjectFileEventBuilderTest extends Base
{
    public function testWithMissingFile(): void
    {
        $projectFileEventBuilder = new ProjectFileEventBuilder($this->container);
        $projectFileEventBuilder->withFileId(42);
        $this->assertNull($projectFileEventBuilder->buildEvent());
    }

    public function testBuild(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectFileModel = new ProjectFileModel($this->container);
        $projectFileEventBuilder = new ProjectFileEventBuilder($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $projectFileModel->create(1, 'Test', '/tmp/test', 123));

        $event = $projectFileEventBuilder->withFileId(1)->buildEvent();

        $this->assertInstanceOf(ProjectFileEvent::class, $event);
        $this->assertNotEmpty($event['file']);
        $this->assertNotEmpty($event['project']);
        $this->assertNull($event->getTaskId());
        $this->assertEquals(1, $event->getProjectId());
    }
}
