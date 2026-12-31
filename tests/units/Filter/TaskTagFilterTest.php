<?php

declare(strict_types=1);

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Filter\TaskTagFilter;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\TaskTagModel;

class TaskTagFilterTest extends Base
{
    public function testWithMultipleMatches(): void
    {
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskTagModel = new TaskTagModel($this->container);
        $query = $taskFinderModel->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test1']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'test2']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 1, 'title' => 'test3']));

        $this->assertTrue($taskTagModel->save(1, 1, ['My tag 1', 'My tag 2', 'My tag 3']));
        $this->assertTrue($taskTagModel->save(1, 2, ['My tag 3']));

        $filter = new TaskTagFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('my tag 3');
        $filter->apply();

        $tasks = $query->asc(TaskModel::TABLE.'.title')->findAll();
        $this->assertCount(2, $tasks);
        $this->assertEquals('test1', $tasks[0]['title']);
        $this->assertEquals('test2', $tasks[1]['title']);
    }

    public function testWithSingleMatch(): void
    {
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskTagModel = new TaskTagModel($this->container);
        $query = $taskFinderModel->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test1']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'test2']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 1, 'title' => 'test3']));

        $this->assertTrue($taskTagModel->save(1, 1, ['My tag 1', 'My tag 2', 'My tag 3']));
        $this->assertTrue($taskTagModel->save(1, 2, ['My tag 3']));

        $filter = new TaskTagFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('my tag 2');
        $filter->apply();

        $tasks = $query->findAll();
        $this->assertCount(1, $tasks);
        $this->assertEquals('test1', $tasks[0]['title']);
    }

    public function testWithNoMatch(): void
    {
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskTagModel = new TaskTagModel($this->container);
        $query = $taskFinderModel->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test1']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'test2']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 1, 'title' => 'test3']));

        $this->assertTrue($taskTagModel->save(1, 1, ['My tag 1', 'My tag 2', 'My tag 3']));
        $this->assertTrue($taskTagModel->save(1, 2, ['My tag 3']));

        $filter = new TaskTagFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('my tag 42');
        $filter->apply();

        $tasks = $query->findAll();
        $this->assertCount(0, $tasks);
    }

    public function testWithSameTagInMultipleProjects(): void
    {
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskTagModel = new TaskTagModel($this->container);
        $query = $taskFinderModel->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(2, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test1']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 2, 'title' => 'test2']));

        $this->assertTrue($taskTagModel->save(1, 1, ['My tag']));
        $this->assertTrue($taskTagModel->save(2, 2, ['My tag']));

        $filter = new TaskTagFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('my tag');
        $filter->apply();

        $tasks = $query->asc(TaskModel::TABLE.'.title')->findAll();
        $this->assertCount(2, $tasks);
        $this->assertEquals('test1', $tasks[0]['title']);
        $this->assertEquals('test2', $tasks[1]['title']);
    }

    public function testWithNone(): void
    {
        $taskFinderModel = new TaskFinderModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskTagModel = new TaskTagModel($this->container);
        $query = $taskFinderModel->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test1']));
        $this->assertEquals(2, $taskCreationModel->create(['project_id' => 1, 'title' => 'test2']));
        $this->assertEquals(3, $taskCreationModel->create(['project_id' => 1, 'title' => 'test3']));

        $this->assertTrue($taskTagModel->save(1, 1, ['My tag 1', 'My tag 2', 'My tag 3']));
        $this->assertTrue($taskTagModel->save(1, 2, ['My tag 3']));

        $filter = new TaskTagFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('none');
        $filter->apply();

        $tasks = $query->findAll();
        $this->assertCount(1, $tasks);
        $this->assertEquals('test3', $tasks[0]['title']);
    }
}
