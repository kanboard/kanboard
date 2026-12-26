<?php

declare(strict_types=1);

namespace KanboardTests\units\Template;

use KanboardTests\units\Base;
use Kanboard\Formatter\BoardFormatter;
use Kanboard\Model\ColumnModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\SwimlaneModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;

class BoardTableColumnTemplateTest extends Base
{
    public function testTaskLimitAcrossSwimlanes(): void
    {
        $board = $this->createBoard(0);

        $this->assertStringContainsString('</span>4</span>/<span title="Task limit">', $this->renderColumnHeader($board, 0));
        $this->assertStringContainsString('</span>4</span>/<span title="Task limit">', $this->renderColumnHeader($board, 1));
    }

    public function testTaskLimitPerSwimlane(): void
    {
        $board = $this->createBoard(1);

        $this->assertStringContainsString('</span>2</span>/<span title="Task limit">', $this->renderColumnHeader($board, 0));
        $this->assertStringContainsString('</span>2</span>/<span title="Task limit">', $this->renderColumnHeader($board, 1));
        $this->assertStringNotContainsString('</span>4</span>/<span title="Task limit">', $this->renderColumnHeader($board, 0));
    }

    private function createBoard(int $perSwimlaneTaskLimits): array
    {
        $projectModel = new ProjectModel($this->container);
        $swimlaneModel = new SwimlaneModel($this->container);
        $columnModel = new ColumnModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test', 'per_swimlane_task_limits' => $perSwimlaneTaskLimits]));
        $this->assertEquals(2, $swimlaneModel->create(1, 'Swimlane 1'));
        $this->assertTrue($columnModel->update(1, 'Backlog', 3));

        foreach ([1, 1, 2, 2] as $swimlaneId) {
            $this->assertNotFalse($taskCreationModel->create(['title' => 'Task', 'project_id' => 1, 'swimlane_id' => $swimlaneId, 'column_id' => 1]));
        }

        return BoardFormatter::getInstance($this->container)
            ->withQuery($taskFinderModel->getExtendedQuery())
            ->withProjectId(1)
            ->format();
    }

    private function renderColumnHeader(array $board, int $index): string
    {
        $html = $this->container['template']->render('board/table_column', [
            'project' => $this->container['projectModel']->getById(1),
            'swimlane' => $board[$index],
            'not_editable' => true,
        ]);

        return substr($html, 0, strpos($html, 'board-column-header-2'));
    }
}
