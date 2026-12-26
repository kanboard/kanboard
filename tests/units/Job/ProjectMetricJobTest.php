<?php

declare(strict_types=1);

namespace KanboardTests\units\Job;

use KanboardTests\units\Base;
use Kanboard\Job\ProjectMetricJob;
use Kanboard\Model\ProjectDailyColumnStatsModel;
use Kanboard\Model\ProjectDailyStatsModel;

class ProjectMetricJobTest extends Base
{
    public function testJobParams(): void
    {
        $projectMetricJob = new ProjectMetricJob($this->container);
        $projectMetricJob->withParams(123);

        $this->assertSame(
            [123],
            $projectMetricJob->getJobParams()
        );
    }

    public function testJob(): void
    {
        $this->container['projectDailyColumnStatsModel'] = $this
            ->getMockBuilder(ProjectDailyColumnStatsModel::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['updateTotals'])
            ->getMock();

        $this->container['projectDailyStatsModel'] = $this
            ->getMockBuilder(ProjectDailyStatsModel::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['updateTotals'])
            ->getMock();

        $this->container['projectDailyColumnStatsModel']
            ->expects($this->once())
            ->method('updateTotals')
            ->with(42, date('Y-m-d'));

        $this->container['projectDailyStatsModel']
            ->expects($this->once())
            ->method('updateTotals')
            ->with(42, date('Y-m-d'));

        $job = new ProjectMetricJob($this->container);
        $job->execute(42);
    }
}
