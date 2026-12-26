<?php

declare(strict_types=1);

namespace KanboardTests\units\Formatter;

use KanboardTests\units\Base;
use Kanboard\Formatter\TaskAutoCompleteFormatter;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;

class TaskAutoCompleteFormatterTest extends Base
{
    public function testFormat(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'My Project']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'Task 1', 'project_id' => 1]));
        $this->assertEquals(2, $taskCreationModel->create(['title' => 'Task 2', 'project_id' => 1]));

        $tasks = TaskAutoCompleteFormatter::getInstance($this->container)
            ->withQuery($taskFinderModel->getExtendedQuery())
            ->format();

        $this->assertCount(2, $tasks);
        $this->assertEquals('My Project > #1 Task 1', $tasks[0]['label']);
        $this->assertEquals('Task 1', $tasks[0]['value']);
        $this->assertEquals(1, $tasks[0]['id']);
        $this->assertEquals('My Project > #2 Task 2', $tasks[1]['label']);
        $this->assertEquals('Task 2', $tasks[1]['value']);
        $this->assertEquals(2, $tasks[1]['id']);
    }
}
