<?php

declare(strict_types=1);

namespace KanboardTests\units\Action;

use KanboardTests\units\Base;
use Kanboard\Event\TaskEvent;
use Kanboard\EventBuilder\TaskEventBuilder;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\UserModel;
use Kanboard\Action\TaskEmail;
use Kanboard\Core\Mail\Client;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class TaskEmailTest extends Base
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->container['emailClient'] = $this
            ->getMockBuilder(Client::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['send'])
            ->getMock();
    }

    public function testSuccess(): void
    {
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertTrue($userModel->update(['id' => 1, 'email' => 'admin@localhost']));

        $event = new TaskEvent([
            'task_id' => 1,
            'task' => $taskFinderModel->getDetails(1)
        ]);

        $action = new TaskEmail($this->container);
        $action->setProjectId(1);
        $action->setParam('column_id', 1);
        $action->setParam('user_id', 1);
        $action->setParam('subject', 'My email subject');

        $this->container['emailClient']->expects($this->once())
            ->method('send')
            ->with(
                $this->equalTo('admin@localhost'),
                $this->equalTo('admin'),
                $this->equalTo('My email subject'),
                $this->stringContains('test')
            );

        $this->assertTrue($action->execute($event, TaskModel::EVENT_CLOSE));
    }

    public function testWithEventFromBuilder(): void
    {
        $userModel = new UserModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskEventBuilder = new TaskEventBuilder($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'no tags']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'with tags', 'tags' => ['tag1']]));
        $this->assertTrue($userModel->update(['id' => 1, 'email' => 'admin@localhost']));

        $action = new TaskEmail($this->container);
        $action->setProjectId(1);
        $action->setParam('column_id', 1);
        $action->setParam('user_id', 1);
        $action->setParam('subject', '#{{id}} {{title}}');

        $subjects = [];
        $this->container['emailClient']->expects($this->exactly(2))
            ->method('send')
            ->willReturnCallback(function ($email, $name, $subject) use (&$subjects): void {
                $subjects[] = $subject;
            });

        foreach ([1, 2] as $taskId) {
            $event = $taskEventBuilder->withTaskId($taskId)->buildEvent();
            $this->assertIsArray($event['task']['tags']);
            $this->assertTrue($action->execute($event, TaskModel::EVENT_CLOSE));
        }

        $this->assertSame(['#1 no tags', '#2 with tags'], $subjects);
    }

    public function testWithWrongColumn(): void
    {
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));

        $event = new TaskEvent([
            'task_id' => 1,
            'task' => [
                'project_id' => 1,
                'column_id' => 3,
            ]
        ]);

        $action = new TaskEmail($this->container);
        $action->setProjectId(1);
        $action->setParam('column_id', 2);
        $action->setParam('user_id', 1);
        $action->setParam('subject', 'My email subject');

        $this->assertFalse($action->execute($event, TaskModel::EVENT_CLOSE));
    }
}
