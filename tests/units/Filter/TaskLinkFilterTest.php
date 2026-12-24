<?php

declare(strict_types=1);

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Filter\TaskLinkFilter;
use Kanboard\Model\LinkModel;
use Kanboard\Model\TaskLinkModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;

class TaskLinkFilterTest extends Base
{
    public function testMatchLabel(): void
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $linkModel = new LinkModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'Test 1', 'project_id' => 1]));
        $this->assertEquals(2, $taskCreation->create(['title' => 'Test 2', 'project_id' => 1]));

        $links = $linkModel->getMergedList();

        $this->assertNotFalse($taskLinkModel->create(1, 2, $links[1]['id']));

        $filter = new TaskLinkFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue($links[1]["label"]);
        $filter->apply();

        $result = $query->findAll();
        $this->assertCount(1, $result);
        $this->assertEquals(1, $result[0]["id"]);
    }

    public function testMatchOppositeLabel(): void
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $linkModel = new LinkModel($this->container);
        $taskLinkModel = new TaskLinkModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'Test 1', 'project_id' => 1]));
        $this->assertEquals(2, $taskCreation->create(['title' => 'Test 2', 'project_id' => 1]));

        $links = $linkModel->getMergedList();

        $this->assertNotFalse($taskLinkModel->create(1, 2, $links[1]['id']));

        $filter = new TaskLinkFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue($links[1]["opposite_label"]);
        $filter->apply();

        $result = $query->findAll();
        $this->assertCount(1, $result);
        $this->assertEquals(2, $result[0]["id"]);
    }
}
