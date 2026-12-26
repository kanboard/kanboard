<?php

declare(strict_types=1);

namespace KanboardTests\units\Job;

use KanboardTests\units\Base;
use Kanboard\Job\CommentEventJob;
use Kanboard\Model\CommentModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Core\Queue\QueueManager;
use Kanboard\Job\UserMentionJob;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class CommentEventJobTest extends Base
{
    public function testJobParams(): void
    {
        $commentEventJob = new CommentEventJob($this->container);
        $commentEventJob->withParams(123, 'foobar');

        $this->assertSame([123, 'foobar'], $commentEventJob->getJobParams());
    }

    public function testWithMissingComment(): void
    {
        $this->container['dispatcher']->addListener(CommentModel::EVENT_CREATE, function (): void {
        });

        $commentEventJob = new CommentEventJob($this->container);
        $commentEventJob->execute(42, CommentModel::EVENT_CREATE);

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertEmpty($called);
    }

    public function testTriggerEvents(): void
    {
        $this->container['dispatcher']->addListener(CommentModel::EVENT_CREATE, function (): void {
        });
        $this->container['dispatcher']->addListener(CommentModel::EVENT_UPDATE, function (): void {
        });
        $this->container['dispatcher']->addListener(CommentModel::EVENT_DELETE, function (): void {
        });

        $commentModel = new CommentModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'comment' => 'foobar', 'user_id' => 1]));
        $this->assertTrue($commentModel->update(['id' => 1, 'comment' => 'test']));
        $this->assertTrue($commentModel->remove(1));

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(3, $called);
        $this->assertEquals(CommentModel::EVENT_CREATE, $called[0]['event']);
        $this->assertEquals(CommentModel::EVENT_UPDATE, $called[1]['event']);
        $this->assertEquals(CommentModel::EVENT_DELETE, $called[2]['event']);
    }

    public function testThatUserMentionJobIsCalled(): void
    {
        $comment = 'some comment';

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
            ->with($comment, CommentModel::EVENT_USER_MENTION, $this->anything())
            ->willReturn($this->container['userMentionJob']);

        $commentModel = new CommentModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $commentEventJob = new CommentEventJob($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'comment' => $comment, 'user_id' => 1]));

        $commentEventJob->execute(1, CommentModel::EVENT_CREATE);
    }
}
