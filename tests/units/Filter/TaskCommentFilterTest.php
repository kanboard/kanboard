<?php

namespace KanboardTests\units\Filter;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Filter\TaskCommentFilter;
use Kanboard\Model\CommentModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;

class TaskCommentFilterTest extends Base
{
    public function testMatch()
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $commentModel = new CommentModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(array('name' => 'Test')));
        $this->assertEquals(1, $taskCreation->create(array('title' => 'Test', 'project_id' => 1)));
        $this->assertEquals(1, $commentModel->create(array('task_id' => 1, 'user_id' => 1, 'comment' => 'This is a test')));
        $this->assertEquals(2, $commentModel->create(array('task_id' => 1, 'user_id' => 1, 'comment' => 'This is another test')));

        $filter = new TaskCommentFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('test');
        $filter->apply();

        $this->assertCount(1, $query->findAll());
    }

    public function testNoMatch()
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $commentModel = new CommentModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(array('name' => 'Test')));
        $this->assertEquals(1, $taskCreation->create(array('title' => 'Test', 'project_id' => 1)));
        $this->assertEquals(1, $commentModel->create(array('task_id' => 1, 'user_id' => 1, 'comment' => 'This is a test')));

        $filter = new TaskCommentFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('foobar');
        $filter->apply();

        $this->assertCount(0, $query->findAll());
    }

    public function testMatchOnlyCommentsVisibleToRole()
    {
        $this->createCommentsWithEachVisibility();

        $this->assertSame(array(1), $this->search('needle', null));
        $this->assertSame(array(1), $this->search('needle', ''));
        $this->assertSame(array(1), $this->search('needle', Role::APP_USER));
        $this->assertSame(array(1, 2), $this->search('needle', Role::APP_MANAGER));
        $this->assertSame(array(1, 2, 3), $this->search('needle', Role::APP_ADMIN));
    }

    public function testTaskLexerUsesSessionRole()
    {
        $this->createCommentsWithEachVisibility();

        $_SESSION['user'] = array('id' => 2, 'role' => Role::APP_USER, 'username' => 'user');
        $this->assertSame(array(1), $this->searchWithLexer('comment:"needle"'));
        $this->assertSame(array(), $this->searchWithLexer('comment:"admin needle"'));

        $_SESSION['user'] = array('id' => 3, 'role' => Role::APP_MANAGER, 'username' => 'manager');
        $this->assertSame(array(1, 2), $this->searchWithLexer('comment:"needle"'));

        $_SESSION['user'] = array('id' => 1, 'role' => Role::APP_ADMIN, 'username' => 'admin');
        $this->assertSame(array(1, 2, 3), $this->searchWithLexer('comment:"needle"'));
        $this->assertSame(array(3), $this->searchWithLexer('comment:"admin needle"'));
    }

    private function createCommentsWithEachVisibility()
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
    }

    private function search($value, $role)
    {
        $taskFinder = new TaskFinderModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $filter = new TaskCommentFilter();
        $filter->setDatabase($this->container['db']);

        if ($role !== null) {
            $filter->setCurrentUserRole($role);
        }

        $filter->withQuery($query);
        $filter->withValue($value);
        $filter->apply();

        return $this->getSortedTaskIds($query->findAll());
    }

    private function searchWithLexer($search)
    {
        return $this->getSortedTaskIds($this->container['taskLexer']->build($search)->toArray());
    }

    private function getSortedTaskIds(array $tasks)
    {
        $taskIds = array_map('intval', array_column($tasks, 'id'));
        sort($taskIds);

        return $taskIds;
    }
}
