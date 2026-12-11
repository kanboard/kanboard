<?php

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Filter\TaskSearchFilter;
use Kanboard\Model\CommentModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;

class TaskSearchFilterTest extends Base
{
    public function testMatchTitleDescriptionAndComment()
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $commentModel = new CommentModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(array('name' => 'Test')));
        $this->assertEquals(1, $taskCreation->create(array('title' => 'needle title', 'project_id' => 1)));
        $this->assertEquals(2, $taskCreation->create(array('title' => 'Description task', 'description' => 'needle description', 'project_id' => 1)));
        $this->assertEquals(3, $taskCreation->create(array('title' => 'Comment task', 'project_id' => 1)));
        $this->assertEquals(1, $commentModel->create(array('task_id' => 3, 'user_id' => 1, 'comment' => 'needle comment')));

        $filter = new TaskSearchFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('needle');
        $filter->apply();

        $taskIds = array_column($query->findAll(), 'id');
        sort($taskIds);

        $this->assertSame(array(1, 2, 3), $taskIds);
    }

    public function testMatchTaskId()
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(array('name' => 'Test')));
        $this->assertEquals(1, $taskCreation->create(array('title' => 'Task 1', 'project_id' => 1)));
        $this->assertEquals(2, $taskCreation->create(array('title' => 'Task 2', 'project_id' => 1)));

        $filter = new TaskSearchFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('#2');
        $filter->apply();

        $tasks = $query->findAll();

        $this->assertCount(1, $tasks);
        $this->assertEquals(2, $tasks[0]['id']);
    }

    public function testMatchIsCaseInsensitiveForUnicode()
    {
        $taskCreation = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(array('name' => 'Test')));
        $this->assertEquals(1, $taskCreation->create(array('title' => 'Änderung Config', 'project_id' => 1)));
        $this->assertEquals(2, $taskCreation->create(array('title' => 'Привет мир', 'project_id' => 1)));
        $this->assertEquals(3, $taskCreation->create(array('title' => 'Other task', 'project_id' => 1)));

        $this->assertSame(array(1), $this->search('änderung'));
        $this->assertSame(array(1), $this->search('ÄNDERUNG'));
        $this->assertSame(array(1), $this->search('config'));
        $this->assertSame(array(2), $this->search('привет'));
        $this->assertSame(array(2), $this->search('МИР'));
    }

    public function testMatchOnlyCommentsVisibleToRole()
    {
        $taskCreation = new TaskCreationModel($this->container);
        $commentModel = new CommentModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(array('name' => 'Test')));
        $this->assertEquals(1, $taskCreation->create(array('title' => 'Task 1', 'project_id' => 1)));
        $this->assertEquals(2, $taskCreation->create(array('title' => 'Task 2', 'project_id' => 1)));
        $this->assertEquals(3, $taskCreation->create(array('title' => 'Task 3', 'project_id' => 1)));
        $this->assertEquals(1, $commentModel->create(array('task_id' => 1, 'user_id' => 1, 'comment' => 'user needle', 'visibility' => Role::APP_USER)));
        $this->assertEquals(2, $commentModel->create(array('task_id' => 2, 'user_id' => 1, 'comment' => 'manager needle', 'visibility' => Role::APP_MANAGER)));
        $this->assertEquals(3, $commentModel->create(array('task_id' => 3, 'user_id' => 1, 'comment' => 'admin needle', 'visibility' => Role::APP_ADMIN)));

        $this->assertSame(array(1), $this->search('needle'));
        $this->assertSame(array(1), $this->search('needle', ''));
        $this->assertSame(array(1), $this->search('needle', Role::APP_USER));
        $this->assertSame(array(1, 2), $this->search('needle', Role::APP_MANAGER));
        $this->assertSame(array(1, 2, 3), $this->search('needle', Role::APP_ADMIN));
        $this->assertSame(array(3), $this->search('Task 3', Role::APP_USER));
    }

    private function search($value, $role = null)
    {
        $taskFinder = new TaskFinderModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $filter = new TaskSearchFilter();
        $filter->setDatabase($this->container['db']);

        if ($role !== null) {
            $filter->setCurrentUserRole($role);
        }
        $filter->withQuery($query);
        $filter->withValue($value);
        $filter->apply();

        $taskIds = array_column($query->findAll(), 'id');
        sort($taskIds);

        return array_map('intval', $taskIds);
    }
}
