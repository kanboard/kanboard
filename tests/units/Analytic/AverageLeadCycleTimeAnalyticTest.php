<?php

declare(strict_types=1);

namespace KanboardTests\units\Analytic;

use KanboardTests\units\Base;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskModel;
use Kanboard\Analytic\AverageLeadCycleTimeAnalytic;
use ReflectionMethod;

class AverageLeadCycleTimeAnalyticTest extends Base
{
    public function testBuild(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $averageLeadCycleTimeAnalytic = new AverageLeadCycleTimeAnalytic($this->container);
        $now = time();

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test1']));

        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertEquals(4, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertEquals(5, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));

        // LT=3600 CT=1800
        $this->container['db']->table(TaskModel::TABLE)->eq('id', 1)->update(['date_completed' => $now + 3600, 'date_started' => $now + 1800]);

        // LT=1800 CT=900
        $this->container['db']->table(TaskModel::TABLE)->eq('id', 2)->update(['date_completed' => $now + 1800, 'date_started' => $now + 900]);

        // LT=3600 CT=0
        $this->container['db']->table(TaskModel::TABLE)->eq('id', 3)->update(['date_completed' => $now + 3600]);

        // LT=2*3600 CT=0
        $this->container['db']->table(TaskModel::TABLE)->eq('id', 4)->update(['date_completed' => $now + 2 * 3600]);

        // CT=0
        $this->container['db']->table(TaskModel::TABLE)->eq('id', 5)->update(['date_started' => $now + 900]);

        $stats = $averageLeadCycleTimeAnalytic->build(1);

        $this->assertEquals(5, $stats['count']);
        $this->assertEqualsWithDelta(3600 + 1800 + 3600 + 2 * 3600, $stats['total_lead_time'], 10, '');
        $this->assertEqualsWithDelta(1800 + 900, $stats['total_cycle_time'], 5, '');
        $this->assertEqualsWithDelta((3600 + 1800 + 3600 + 2 * 3600) / 5, $stats['avg_lead_time'], 5, '');
        $this->assertEqualsWithDelta((1800 + 900) / 2, $stats['avg_cycle_time'], 5, '');
    }

    public function testAverageCycleTimeIgnoresTasksWithoutStartDate(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $averageLeadCycleTimeAnalytic = new AverageLeadCycleTimeAnalytic($this->container);
        $now = time();
        $sixDays = 6 * 86400;

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));

        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertEquals(4, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));

        $this->container['db']->table(TaskModel::TABLE)->in('id', [1, 2])->update(['date_completed' => $now, 'date_started' => $now - $sixDays]);
        $this->container['db']->table(TaskModel::TABLE)->in('id', [3, 4])->update(['date_completed' => $now]);

        $stats = $averageLeadCycleTimeAnalytic->build(1);

        $this->assertEquals(4, $stats['count']);
        $this->assertEquals(2 * $sixDays, $stats['total_cycle_time']);
        $this->assertEquals($sixDays, $stats['avg_cycle_time']);
    }

    public function testAverageCycleTimeCountsTasksWithZeroCycleTime(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $averageLeadCycleTimeAnalytic = new AverageLeadCycleTimeAnalytic($this->container);
        $now = time();

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));

        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));

        // CT=3600
        $this->container['db']->table(TaskModel::TABLE)->eq('id', 1)->update(['date_completed' => $now, 'date_started' => $now - 3600]);

        // CT=0: moved straight to done
        $this->container['db']->table(TaskModel::TABLE)->eq('id', 2)->update(['date_completed' => $now, 'date_started' => $now]);

        $stats = $averageLeadCycleTimeAnalytic->build(1);

        $this->assertEquals(2, $stats['count']);
        $this->assertEquals(3600, $stats['total_cycle_time']);
        $this->assertEquals(1800, $stats['avg_cycle_time']);
    }

    public function testAverageCycleTimeIgnoresTasksStartedAfterCompletion(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $averageLeadCycleTimeAnalytic = new AverageLeadCycleTimeAnalytic($this->container);
        $now = time();

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));

        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'test']));

        // CT=3600
        $this->container['db']->table(TaskModel::TABLE)->eq('id', 1)->update(['date_completed' => $now, 'date_started' => $now - 3600]);

        // Start date after completion: no cycle time
        $this->container['db']->table(TaskModel::TABLE)->eq('id', 2)->update(['date_completed' => $now, 'date_started' => $now + 3600]);

        $stats = $averageLeadCycleTimeAnalytic->build(1);

        $this->assertEquals(2, $stats['count']);
        $this->assertEquals(3600, $stats['total_cycle_time']);
        $this->assertEquals(3600, $stats['avg_cycle_time']);
    }

    public function testCalculateAverageAcceptsFloatTotal(): void
    {
        $averageLeadCycleTimeAnalytic = new AverageLeadCycleTimeAnalytic($this->container);
        $method = new ReflectionMethod($averageLeadCycleTimeAnalytic, 'calculateAverage');

        // On 32-bit PHP, a sum past PHP_INT_MAX becomes a float
        $total = (float) PHP_INT_MAX * 2;

        $this->assertSame((int) ($total / 4), $method->invoke($averageLeadCycleTimeAnalytic, $total, 4));
    }

    public function testBuildWithNoTasks(): void
    {
        $projectModel = new ProjectModel($this->container);
        $averageLeadCycleTimeAnalytic = new AverageLeadCycleTimeAnalytic($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test1']));

        $stats = $averageLeadCycleTimeAnalytic->build(1);

        $expected = [
            'count' => 0,
            'total_lead_time' => 0,
            'total_cycle_time' => 0,
            'avg_lead_time' => 0,
            'avg_cycle_time' => 0,
        ];

        $this->assertEquals($expected, $stats);
    }
}
