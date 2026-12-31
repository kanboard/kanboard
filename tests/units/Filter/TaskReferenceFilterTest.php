<?php

declare(strict_types=1);

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Filter\TaskReferenceFilter;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;

class TaskReferenceFilterTest extends Base
{
    public function testWithoutMatch(): void
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'Test', 'project_id' => 1]));

        $filter = new TaskReferenceFilter();
        $filter->withQuery($query);
        $filter->withValue('aaa-bbb');
        $filter->apply();

        $this->assertCount(0, $query->findAll());
    }

    public function testWithExactMatch(): void
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'Test', 'project_id' => 1, 'reference' => 'aaa-bbb']));

        $filter = new TaskReferenceFilter();
        $filter->withQuery($query);
        $filter->withValue('aaa-bbb');
        $filter->apply();

        $this->assertCount(1, $query->findAll());
    }

    public function testWithWildCard(): void
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'Test', 'project_id' => 1, 'reference' => 'aaa-bbb']));

        $filter = new TaskReferenceFilter();
        $filter->withQuery($query);
        $filter->withValue('aaa-*');
        $filter->apply();

        $this->assertCount(1, $query->findAll());
    }

    public function testWithSqlWildcardsMatchedLiterally(): void
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'A', 'project_id' => 1, 'reference' => 'INV_1']));
        $this->assertEquals(2, $taskCreation->create(['title' => 'B', 'project_id' => 1, 'reference' => 'INV-1']));
        $this->assertEquals(3, $taskCreation->create(['title' => 'C', 'project_id' => 1, 'reference' => '50%']));
        $this->assertEquals(4, $taskCreation->create(['title' => 'D', 'project_id' => 1, 'reference' => '[x]!']));

        $this->assertEquals(['INV_1'], $this->findReferences($taskFinder, 'INV_1'));
        $this->assertEquals(['INV-1'], $this->findReferences($taskFinder, 'inv-1'));
        $this->assertEquals(['50%'], $this->findReferences($taskFinder, '50%'));
        $this->assertEquals(['[x]!'], $this->findReferences($taskFinder, '[X]!'));
        $this->assertEquals([], $this->findReferences($taskFinder, '%'));
        $this->assertEquals(['INV_1', 'INV-1'], $this->findReferences($taskFinder, 'INV*'));
        $this->assertEquals(['INV_1'], $this->findReferences($taskFinder, 'INV_*'));
    }

    private function findReferences(TaskFinderModel $taskFinder, string $value)
    {
        $query = $taskFinder->getExtendedQuery();

        $filter = new TaskReferenceFilter();
        $filter->withQuery($query);
        $filter->withValue($value);
        $filter->apply();

        return $query->asc(\Kanboard\Model\TaskModel::TABLE.'.id')->findAllByColumn(\Kanboard\Model\TaskModel::TABLE.'.reference');
    }

    public function testWithNone(): void
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'A', 'project_id' => 1, 'reference' => 'aaa-bbb']));
        $this->assertEquals(2, $taskCreation->create(['title' => 'B', 'project_id' => 1]));

        $filter = new TaskReferenceFilter();
        $filter->withQuery($query);
        $filter->withValue('none');
        $filter->apply();

        $this->assertCount(1, $query->findAll());
    }
}
