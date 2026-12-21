<?php

namespace KanboardTests\units\Job;

use KanboardTests\units\Base;
use Kanboard\Job\ProjectMetricJob;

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
            ->getMockBuilder('\Kanboard\Model\ProjectDailyColumnStatsModel')
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['updateTotals'])
            ->getMock();

        $this->container['projectDailyStatsModel'] = $this
            ->getMockBuilder('\Kanboard\Model\ProjectDailyStatsModel')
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
