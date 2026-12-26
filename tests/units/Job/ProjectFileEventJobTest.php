<?php

declare(strict_types=1);

namespace KanboardTests\units\Job;

use KanboardTests\units\Base;
use Kanboard\Job\ProjectFileEventJob;
use Kanboard\Model\ProjectFileModel;
use Kanboard\Model\ProjectModel;

class ProjectFileEventJobTest extends Base
{
    public function testJobParams(): void
    {
        $projectFileEventJob = new ProjectFileEventJob($this->container);
        $projectFileEventJob->withParams(123, 'foobar');

        $this->assertSame([123, 'foobar'], $projectFileEventJob->getJobParams());
    }

    public function testWithMissingFile(): void
    {
        $this->container['dispatcher']->addListener(ProjectFileModel::EVENT_CREATE, function (): void {
        });

        $projectFileEventJob = new ProjectFileEventJob($this->container);
        $projectFileEventJob->execute(42, ProjectFileModel::EVENT_CREATE);

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertEmpty($called);
    }

    public function testTriggerEvents(): void
    {
        $this->container['dispatcher']->addListener(ProjectFileModel::EVENT_CREATE, function (): void {
        });

        $projectModel = new ProjectModel($this->container);
        $projectFileModel = new ProjectFileModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $projectFileModel->create(1, 'Test', '/tmp/test', 123));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
        $this->assertEquals(ProjectFileModel::EVENT_CREATE, $called[0]['event']);
    }
}
