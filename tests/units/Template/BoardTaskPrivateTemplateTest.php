<?php

namespace KanboardTests\units\Template;

use KanboardTests\units\Base;
use Kanboard\Formatter\BoardFormatter;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;

class BoardTaskPrivateTemplateTest extends Base
{
    public function testTaskDataAttributesAreEscaped(): void
    {
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'Task', 'project_id' => 1, 'owner_id' => 1]));

        $board = BoardFormatter::getInstance($this->container)
            ->withQuery($taskFinderModel->getExtendedQuery())
            ->withProjectId(1)
            ->format();

        $task = $board[0]['columns'][0]['tasks'][0];
        $task['owner_id'] = '"><b>x</b>';
        $task['category_id'] = '"><b>x</b>';

        $html = $this->container['template']->render('board/task_private', [
            'task' => $task,
            'project' => $projectModel->getById(1),
            'not_editable' => false,
            'board_highlight_period' => 0,
        ]);

        $this->assertStringContainsString('data-column-id="1"', $html);
        $this->assertStringContainsString('data-swimlane-id="1"', $html);
        $this->assertStringContainsString('data-owner-id="&quot;&gt;&lt;b&gt;x&lt;/b&gt;"', $html);
        $this->assertStringContainsString('data-category-id="&quot;&gt;&lt;b&gt;x&lt;/b&gt;"', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
    }
}
