<?php

declare(strict_types=1);

namespace KanboardTests\units\Analytic;

use KanboardTests\units\Base;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Analytic\EstimatedTimeComparisonAnalytic;

class EstimatedTimeComparisonAnalyticTest extends Base
{
    public function testBuild(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $estimatedTimeComparisonAnalytic = new EstimatedTimeComparisonAnalytic($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test1']));

        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_estimated' => 5.5]));
        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_estimated' => 1.75]));
        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_estimated' => 1.25, 'is_active' => 0]));

        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_spent' => 8.25]));
        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_spent' => 0.25]));
        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_spent' => 0.5, 'is_active' => 0]));

        $expected = [
            'open' => [
                'time_spent' => 8.5,
                'time_estimated' => 7.25,
            ],
            'closed' => [
                'time_spent' => 0.5,
                'time_estimated' => 1.25,
            ]
        ];

        $this->assertEquals($expected, $estimatedTimeComparisonAnalytic->build(1));
    }

    public function testBuildWithNoClosedTask(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $estimatedTimeComparisonAnalytic = new EstimatedTimeComparisonAnalytic($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test1']));

        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_estimated' => 5.5]));
        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_estimated' => 1.75]));

        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_spent' => 8.25]));
        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_spent' => 0.25]));

        $expected = [
            'open' => [
                'time_spent' => 8.5,
                'time_estimated' => 7.25,
            ],
            'closed' => [
                'time_spent' => 0,
                'time_estimated' => 0,
            ]
        ];

        $this->assertEquals($expected, $estimatedTimeComparisonAnalytic->build(1));
    }

    public function testBuildWithOnlyClosedTask(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $estimatedTimeComparisonAnalytic = new EstimatedTimeComparisonAnalytic($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'test1']));

        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_estimated' => 5.5, 'is_active' => 0]));
        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_estimated' => 1.75, 'is_active' => 0]));

        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_spent' => 8.25, 'is_active' => 0]));
        $this->assertNotFalse($taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'time_spent' => 0.25, 'is_active' => 0]));

        $expected = [
            'closed' => [
                'time_spent' => 8.5,
                'time_estimated' => 7.25,
            ],
            'open' => [
                'time_spent' => 0,
                'time_estimated' => 0,
            ]
        ];

        $this->assertEquals($expected, $estimatedTimeComparisonAnalytic->build(1));
    }
}
