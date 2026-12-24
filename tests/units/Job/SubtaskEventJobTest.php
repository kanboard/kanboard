<?php

declare(strict_types=1);

namespace KanboardTests\units\Job;

use KanboardTests\units\Base;
use Kanboard\Job\SubtaskEventJob;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;

class SubtaskEventJobTest extends Base
{
    public function testJobParams(): void
    {
        $subtaskEventJob = new SubtaskEventJob($this->container);
        $subtaskEventJob->withParams(123, ['foobar'], ['k' => 'v']);

        $this->assertSame([123, ['foobar'], ['k' => 'v']], $subtaskEventJob->getJobParams());
    }

    public function testWithMissingSubtask(): void
    {
        $this->container['dispatcher']->addListener(SubtaskModel::EVENT_CREATE, function (): void {
        });

        $subtaskEventJob = new SubtaskEventJob($this->container);
        $subtaskEventJob->execute(42, [SubtaskModel::EVENT_CREATE]);

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertEmpty($called);
    }

    public function testTriggerEvents(): void
    {
        $this->container['dispatcher']->addListener(SubtaskModel::EVENT_CREATE, function (): void {
        });
        $this->container['dispatcher']->addListener(SubtaskModel::EVENT_UPDATE, function (): void {
        });
        $this->container['dispatcher']->addListener(SubtaskModel::EVENT_DELETE, function (): void {
        });
        $this->container['dispatcher']->addListener(SubtaskModel::EVENT_CREATE_UPDATE, function (): void {
        });

        $subtaskModel = new SubtaskModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertEquals(1, $subtaskModel->create(['task_id' => 1, 'title' => 'before']));
        $this->assertTrue($subtaskModel->update(['id' => 1, 'task_id' => 1, 'title' => 'after']));
        $this->assertTrue($subtaskModel->remove(1));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(5, $called);
    }
}
