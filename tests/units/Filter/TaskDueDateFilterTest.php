<?php

declare(strict_types=1);

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Filter\TaskDueDateFilter;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;

class TaskDueDateFilterTest extends Base
{
    public function testLocalDayBoundaries(): void
    {
        $project = new ProjectModel($this->container);
        $tasks = new TaskCreationModel($this->container);
        $finder = new TaskFinderModel($this->container);
        $projectId = $project->create(['name' => 'Test']);
        $timezone = date_default_timezone_get();
        date_default_timezone_set('Europe/Paris');

        try {
            foreach (['2026-03-29', '2026-10-25'] as $date) {
                $last = $tasks->create(['project_id' => $projectId, 'title' => 'Last second', 'date_due' => strtotime($date.' 23:59:59')]);
                $next = $tasks->create(['project_id' => $projectId, 'title' => 'Midnight', 'date_due' => strtotime($date.' +1 day')]);

                foreach (['' => $last, '<=' => $last, '>' => $next] as $operator => $expected) {
                    $query = $finder->getExtendedQuery()->in('tasks.id', [$last, $next]);
                    $filter = new TaskDueDateFilter($operator.$date);
                    $filter->setDateParser($this->container['dateParser'])->withQuery($query)->apply();
                    $this->assertEquals([$expected], array_column($query->findAll(), 'id'), $operator.$date);
                }
            }
        } finally {
            date_default_timezone_set($timezone);
        }
    }
}
