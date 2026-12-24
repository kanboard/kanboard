<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\TaskModel;
use Kanboard\Model\CategoryModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\ProjectModel;

class TaskModelTest extends Base
{
    public function testRemove(): void
    {
        $taskModel = new TaskModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'UnitTest']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'Task #1', 'project_id' => 1]));

        $this->assertTrue($taskModel->remove(1));
        $this->assertFalse($taskModel->remove(1234));
    }

    public function testGetTaskIdFromText(): void
    {
        $taskModel = new TaskModel($this->container);
        $this->assertEquals(123, $taskModel->getTaskIdFromText('My task #123'));
        $this->assertEquals(0, $taskModel->getTaskIdFromText('My task 123'));
    }

    public function testHasValidProjectReferences(): void
    {
        $taskModel = new TaskModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $categoryModel = new CategoryModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Project #1']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Project #2']));
        $this->assertEquals(1, $categoryModel->create(['name' => 'Category #1', 'project_id' => 1]));
        $this->assertEquals(2, $categoryModel->create(['name' => 'Category #2', 'project_id' => 2]));

        $this->assertTrue($taskModel->hasValidProjectReferences(1, []));
        $this->assertTrue($taskModel->hasValidProjectReferences(1, ['column_id' => 0, 'swimlane_id' => 0, 'category_id' => 0]));
        $this->assertTrue($taskModel->hasValidProjectReferences(1, ['column_id' => 4, 'swimlane_id' => 1, 'category_id' => 1]));
        $this->assertTrue($taskModel->hasValidProjectReferences('2', ['column_id' => '5', 'swimlane_id' => '2', 'category_id' => '2']));

        $this->assertFalse($taskModel->hasValidProjectReferences(1, ['column_id' => 5]));
        $this->assertFalse($taskModel->hasValidProjectReferences(1, ['swimlane_id' => 2]));
        $this->assertFalse($taskModel->hasValidProjectReferences(1, ['category_id' => 2]));
        $this->assertFalse($taskModel->hasValidProjectReferences(1, ['column_id' => 999]));
    }
}
