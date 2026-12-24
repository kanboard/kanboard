<?php

declare(strict_types=1);

namespace KanboardTests\units\EventBuilder;

use KanboardTests\units\Base;
use Kanboard\EventBuilder\CommentEventBuilder;
use Kanboard\Model\CommentModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Event\CommentEvent;

class CommentEventBuilderTest extends Base
{
    public function testWithMissingComment(): void
    {
        $commentEventBuilder = new CommentEventBuilder($this->container);
        $commentEventBuilder->withCommentId(42);
        $this->assertNull($commentEventBuilder->buildEvent());
    }

    public function testBuild(): void
    {
        $commentModel = new CommentModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $commentEventBuilder = new CommentEventBuilder($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'comment' => 'bla bla', 'user_id' => 1]));

        $commentEventBuilder->withCommentId(1);
        $event = $commentEventBuilder->buildEvent();

        $this->assertInstanceOf(CommentEvent::class, $event);
        $this->assertNotEmpty($event['comment']);
        $this->assertNotEmpty($event['task']);
        $this->assertEquals(1, $event->getTaskId());
        $this->assertEquals(1, $event->getProjectId());
    }
}
