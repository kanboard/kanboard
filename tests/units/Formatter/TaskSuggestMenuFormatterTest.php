<?php

declare(strict_types=1);

namespace KanboardTests\units\Formatter;

use KanboardTests\units\Base;
use Kanboard\Formatter\TaskSuggestMenuFormatter;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;

class TaskSuggestMenuFormatterTest extends Base
{
    public function testFormat(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskSuggestMenuFormatter = new TaskSuggestMenuFormatter($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'My Project']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'Task 1', 'project_id' => 1]));
        $this->assertEquals(2, $taskCreationModel->create(['title' => 'Task 2', 'project_id' => 1]));

        $result = $taskSuggestMenuFormatter
            ->withQuery($this->container['taskFinderModel']->getExtendedQuery())
            ->format()
        ;

        $expected = [
            [
                'value' => '1',
                'html' => '#1 Task 1 <small>My Project</small>',
            ],
            [
                'value' => '2',
                'html' => '#2 Task 2 <small>My Project</small>',
            ],
        ];

        $this->assertSame($expected, $result);
    }
}
