<?php

declare(strict_types=1);

namespace KanboardTests\units\Job;

use KanboardTests\units\Base;
use Kanboard\Job\TaskEventJob;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\SwimlaneModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\TaskModificationModel;
use Kanboard\Model\TaskPositionModel;
use Kanboard\Model\TaskProjectMoveModel;
use Kanboard\Model\TaskStatusModel;
use Kanboard\Core\Queue\QueueManager;
use Kanboard\Job\UserMentionJob;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class TaskEventJobTest extends Base
{
    public function testJobParams(): void
    {
        $taskEventJob = new TaskEventJob($this->container);
        $taskEventJob->withParams(123, ['foobar'], ['k' => 'v'], ['k1' => 'v1'], ['k2' => 'v2']);

        $this->assertSame(
            [123, ['foobar'], ['k' => 'v'], ['k1' => 'v1'], ['k2' => 'v2']],
            $taskEventJob->getJobParams()
        );
    }

    public function testWithMissingTask(): void
    {
        $this->container['dispatcher']->addListener(TaskModel::EVENT_CREATE, function (): void {
        });

        $taskEventJob = new TaskEventJob($this->container);
        $taskEventJob->execute(42, [TaskModel::EVENT_CREATE]);

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertEmpty($called);
    }

    public function testTriggerCreateEvent(): void
    {
        $this->container['dispatcher']->addListener(TaskModel::EVENT_CREATE, function (): void {
        });
        $this->container['dispatcher']->addListener(TaskModel::EVENT_CREATE_UPDATE, function (): void {
        });

        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(2, $called);
    }

    public function testTriggerUpdateEvent(): void
    {
        $this->container['dispatcher']->addListener(TaskModel::EVENT_UPDATE, function (): void {
        });
        $this->container['dispatcher']->addListener(TaskModel::EVENT_CREATE_UPDATE, function (): void {
        });

        $taskCreationModel = new TaskCreationModel($this->container);
        $taskModificationModel = new TaskModificationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertTrue($taskModificationModel->update(['id' => 1, 'title' => 'new title']));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(3, $called);
    }

    public function testTriggerAssigneeChangeEvent(): void
    {
        $this->container['dispatcher']->addListener(TaskModel::EVENT_ASSIGNEE_CHANGE, function (): void {
        });

        $taskCreationModel = new TaskCreationModel($this->container);
        $taskModificationModel = new TaskModificationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertTrue($taskModificationModel->update(['id' => 1, 'owner_id' => 1]));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
    }

    public function testTriggerCloseEvent(): void
    {
        $this->container['dispatcher']->addListener(TaskModel::EVENT_CLOSE, function (): void {
        });

        $taskCreationModel = new TaskCreationModel($this->container);
        $taskStatusModel = new TaskStatusModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertTrue($taskStatusModel->close(1));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
    }

    public function testTriggerOpenEvent(): void
    {
        $this->container['dispatcher']->addListener(TaskModel::EVENT_OPEN, function (): void {
        });

        $taskCreationModel = new TaskCreationModel($this->container);
        $taskStatusModel = new TaskStatusModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertTrue($taskStatusModel->close(1));
        $this->assertTrue($taskStatusModel->open(1));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
    }

    public function testTriggerMovePositionEvent(): void
    {
        $this->container['dispatcher']->addListener(TaskModel::EVENT_MOVE_POSITION, function (): void {
        });

        $taskCreationModel = new TaskCreationModel($this->container);
        $taskPositionModel = new TaskPositionModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test 1', 'project_id' => 1]));
        $this->assertEquals(2, $taskCreationModel->create(['title' => 'test 2', 'project_id' => 1]));
        $this->assertTrue($taskPositionModel->movePosition(1, 1, 1, 2));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
    }

    public function testTriggerMoveColumnEvent(): void
    {
        $this->container['dispatcher']->addListener(TaskModel::EVENT_MOVE_COLUMN, function (): void {
        });

        $taskCreationModel = new TaskCreationModel($this->container);
        $taskPositionModel = new TaskPositionModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test 1', 'project_id' => 1]));
        $this->assertTrue($taskPositionModel->movePosition(1, 1, 2, 2));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
    }

    public function testTriggerMoveSwimlaneEvent(): void
    {
        $this->container['dispatcher']->addListener(TaskModel::EVENT_MOVE_SWIMLANE, function (): void {
        });

        $taskCreationModel = new TaskCreationModel($this->container);
        $taskPositionModel = new TaskPositionModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $swimlaneModel = new SwimlaneModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $swimlaneModel->create(1, 'S1'));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test 1', 'project_id' => 1]));
        $this->assertTrue($taskPositionModel->movePosition(1, 1, 1, 1, 2));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
    }

    public function testTriggerMoveProjectEvent(): void
    {
        $this->container['dispatcher']->addListener(TaskModel::EVENT_MOVE_PROJECT, function (): void {
        });

        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskProjectMoveModel = new TaskProjectMoveModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test2']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test 1', 'project_id' => 1]));
        $this->assertTrue($taskProjectMoveModel->moveToProject(1, 1));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(1, $called);
    }

    public function testThatUserMentionJobIsCalled(): void
    {
        $description = 'something';

        $this->container['queueManager'] = $this
            ->getMockBuilder(QueueManager::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods([
                'push',
            ])
            ->getMock();

        $this->container['userMentionJob'] = $this
            ->getMockBuilder(UserMentionJob::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods([
                'withParams',
            ])
            ->getMock();

        $this->container['queueManager']
            ->method('push');

        $this->container['userMentionJob']
            ->expects($this->once())
            ->method('withParams')
            ->with($description, TaskModel::EVENT_USER_MENTION, $this->anything())
            ->willReturn($this->container['userMentionJob']);

        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskEventJob = new TaskEventJob($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'description' => $description, 'project_id' => 1]));

        $taskEventJob->execute(1, [TaskModel::EVENT_CREATE]);
    }
}
