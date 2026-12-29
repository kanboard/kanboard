<?php

namespace KanboardTests\units\EventBuilder;

use KanboardTests\units\Base;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\TaskModificationModel;

class TaskTagEventTest extends Base
{
    private array $events = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->events = [];

        foreach ([
            TaskModel::EVENT_CREATE,
            TaskModel::EVENT_CREATE_UPDATE,
            TaskModel::EVENT_UPDATE,
            TaskModel::EVENT_ASSIGNEE_CHANGE,
        ] as $eventName) {
            $this->container['dispatcher']->addListener($eventName, function ($event, $name): void {
                $this->events[$name][] = $event->getAll();
            });
        }
    }

    private function resetEvents(): void
    {
        $this->events = [];
    }

    private function getLastEvent(string $eventName): array
    {
        $this->assertArrayHasKey($eventName, $this->events, "Event $eventName was not dispatched");
        return $this->events[$eventName][count($this->events[$eventName]) - 1];
    }

    private function assertUpdateEvents(): array
    {
        $this->assertSame([
            TaskModel::EVENT_CREATE_UPDATE,
            TaskModel::EVENT_UPDATE,
        ], array_keys($this->events));

        $eventData = $this->getLastEvent(TaskModel::EVENT_UPDATE);
        $this->assertEquals($this->getLastEvent(TaskModel::EVENT_CREATE_UPDATE), $eventData);

        return $eventData;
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

    public function testCreateTaskWithTagsExposesTagsInEvents(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));
        $this->assertEquals(1, $taskCreationModel->create([
            'title' => 'test',
            'project_id' => 1,
            'tags' => ['tag1', 'tag2'],
        ]));

        $expectedTags = [
            ['id' => 1, 'name' => 'tag1', 'color_id' => null],
            ['id' => 2, 'name' => 'tag2', 'color_id' => null],
        ];

        foreach ([TaskModel::EVENT_CREATE, TaskModel::EVENT_CREATE_UPDATE] as $eventName) {
            $eventData = $this->getLastEvent($eventName);
            $this->assertArrayHasKey('tags', $eventData['task']);
            $this->assertTagRows($expectedTags, $eventData['task']['tags']);
        }
    }

    public function testCreateTaskWithoutTagsExposesEmptyTags(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));

        $eventData = $this->getLastEvent(TaskModel::EVENT_CREATE);
        $this->assertArrayHasKey('tags', $eventData['task']);
        $this->assertSame([], $eventData['task']['tags']);
    }

    public function testUpdateTitleAndReplaceTagsExposesTagsInTaskAndChanges(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskModificationModel = new TaskModificationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));
        $this->assertEquals(1, $taskCreationModel->create([
            'title' => 'Before',
            'project_id' => 1,
            'tags' => ['tag1', 'tag2'],
        ]));

        $this->resetEvents();
        $this->assertTrue($taskModificationModel->update([
            'id' => 1,
            'title' => 'After',
            'tags' => ['tag2', 'tag3'],
        ]));

        $eventData = $this->assertUpdateEvents();
        $expectedTags = [
            ['id' => 2, 'name' => 'tag2', 'color_id' => null],
            ['id' => 3, 'name' => 'tag3', 'color_id' => null],
        ];

        $this->assertArrayHasKey('tags', $eventData['task']);
        $this->assertTagRows($expectedTags, $eventData['task']['tags']);
        $this->assertArrayHasKey('tags', $eventData['changes']);
        $this->assertTagRows($expectedTags, $eventData['changes']['tags']);
        $this->assertSame('After', $eventData['changes']['title']);
        $this->assertArrayNotHasKey('date_modification', $eventData['changes']);
    }

    public function testTagsOnlyReplaceAddRemoveAndClearFireUpdateEvents(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskModificationModel = new TaskModificationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));
        $this->assertEquals(1, $taskCreationModel->create([
            'title' => 'test',
            'project_id' => 1,
            'tags' => ['tag1', 'tag2'],
        ]));

        $cases = [
            [
                ['tag2', 'tag3'],
                [
                    ['id' => 2, 'name' => 'tag2', 'color_id' => null],
                    ['id' => 3, 'name' => 'tag3', 'color_id' => null],
                ],
            ],
            [
                ['tag1', 'tag2', 'tag3'],
                [
                    ['id' => 1, 'name' => 'tag1', 'color_id' => null],
                    ['id' => 2, 'name' => 'tag2', 'color_id' => null],
                    ['id' => 3, 'name' => 'tag3', 'color_id' => null],
                ],
            ],
            [
                ['tag2'],
                [
                    ['id' => 2, 'name' => 'tag2', 'color_id' => null],
                ],
            ],
            [
                [],
                [],
            ],
        ];

        foreach ($cases as [$tags, $expectedTags]) {
            $this->resetEvents();
            $this->assertTrue($taskModificationModel->update(['id' => 1, 'tags' => $tags]));

            $eventData = $this->assertUpdateEvents();
            $this->assertSame(['tags'], array_keys($eventData['changes']));
            $this->assertTagRows($expectedTags, $eventData['task']['tags']);
            $this->assertTagRows($expectedTags, $eventData['changes']['tags']);
        }
    }

    public function testUpdateWithSameTagsDoesNotFireEventsRegardlessOfOrder(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskModificationModel = new TaskModificationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));
        $this->assertEquals(1, $taskCreationModel->create([
            'title' => 'test',
            'project_id' => 1,
            'tags' => ['tag1', 'tag2'],
        ]));

        $this->resetEvents();
        $this->assertTrue($taskModificationModel->update(['id' => 1, 'tags' => ['tag1', 'tag2']]));
        $this->assertSame([], $this->events);

        $this->assertTrue($taskModificationModel->update(['id' => 1, 'tags' => ['tag2', 'tag1']]));
        $this->assertSame([], $this->events);
    }

    public function testTagsOnlyAddNewModeReportsFullListAndSkipsNoOp(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskModificationModel = new TaskModificationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));
        $this->assertEquals(1, $taskCreationModel->create([
            'title' => 'test',
            'project_id' => 1,
            'tags' => ['tag1'],
        ]));

        $this->resetEvents();
        $this->assertTrue($taskModificationModel->update([
            'id' => 1,
            'tags' => ['tag2'],
            'tags_only_add_new' => 1,
        ]));

        $eventData = $this->assertUpdateEvents();
        $expectedTags = [
            ['id' => 1, 'name' => 'tag1', 'color_id' => null],
            ['id' => 2, 'name' => 'tag2', 'color_id' => null],
        ];

        $this->assertSame(['tags'], array_keys($eventData['changes']));
        $this->assertTagRows($expectedTags, $eventData['task']['tags']);
        $this->assertTagRows($expectedTags, $eventData['changes']['tags']);

        $this->resetEvents();
        $this->assertTrue($taskModificationModel->update([
            'id' => 1,
            'tags' => ['tag1'],
            'tags_only_add_new' => 1,
        ]));
        $this->assertSame([], $this->events);

        $this->assertTrue($taskModificationModel->update([
            'id' => 1,
            'title' => 'After',
            'tags_only_add_new' => 1,
        ]));

        $eventData = $this->assertUpdateEvents();
        $this->assertSame('After', $eventData['changes']['title']);
        $this->assertArrayNotHasKey('tags', $eventData['changes']);
    }

    public function testAssigneeAndTagsChangeFiresUpdateEvents(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskModificationModel = new TaskModificationModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));

        $this->resetEvents();
        $this->assertTrue($taskModificationModel->update([
            'id' => 1,
            'owner_id' => 1,
            'tags' => ['tag1'],
        ]));

        $eventData = $this->assertUpdateEvents();
        $expectedTags = [
            ['id' => 1, 'name' => 'tag1', 'color_id' => null],
        ];

        $this->assertEquals(1, $eventData['task']['owner_id']);
        $this->assertEquals(1, $eventData['changes']['owner_id']);
        $this->assertTagRows($expectedTags, $eventData['task']['tags']);
        $this->assertTagRows($expectedTags, $eventData['changes']['tags']);

        $this->resetEvents();
        $this->assertTrue($taskModificationModel->update(['id' => 1, 'owner_id' => 0]));
        $this->assertSame([TaskModel::EVENT_ASSIGNEE_CHANGE], array_keys($this->events));

        $eventData = $this->getLastEvent(TaskModel::EVENT_ASSIGNEE_CHANGE);
        $this->assertEquals(0, $eventData['changes']['owner_id']);
        $this->assertArrayNotHasKey('tags', $eventData['changes']);
        $this->assertTagRows($expectedTags, $eventData['task']['tags']);
    }
}
