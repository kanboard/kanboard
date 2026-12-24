<?php

declare(strict_types=1);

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
    public function testMatch(): void
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $commentModel = new CommentModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'Test', 'project_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'user_id' => 1, 'comment' => 'This is a test']));
        $this->assertEquals(2, $commentModel->create(['task_id' => 1, 'user_id' => 1, 'comment' => 'This is another test']));

        $filter = new TaskCommentFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('test');
        $filter->apply();

        $this->assertCount(1, $query->findAll());
    }

    public function testNoMatch(): void
    {
        $taskFinder = new TaskFinderModel($this->container);
        $taskCreation = new TaskCreationModel($this->container);
        $commentModel = new CommentModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $query = $taskFinder->getExtendedQuery();

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'Test', 'project_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'user_id' => 1, 'comment' => 'This is a test']));

        $filter = new TaskCommentFilter();
        $filter->setDatabase($this->container['db']);
        $filter->withQuery($query);
        $filter->withValue('foobar');
        $filter->apply();

        $this->assertCount(0, $query->findAll());
    }

    public function testMatchOnlyCommentsVisibleToRole(): void
    {
        $this->createCommentsWithEachVisibility();

        $this->assertSame([1], $this->search('needle', null));
        $this->assertSame([1], $this->search('needle', ''));
        $this->assertSame([1], $this->search('needle', Role::APP_USER));
        $this->assertSame([1, 2], $this->search('needle', Role::APP_MANAGER));
        $this->assertSame([1, 2, 3], $this->search('needle', Role::APP_ADMIN));
    }

    public function testTaskLexerUsesSessionRole(): void
    {
        $this->createCommentsWithEachVisibility();

        $_SESSION['user'] = ['id' => 2, 'role' => Role::APP_USER, 'username' => 'user'];
        $this->assertSame([1], $this->searchWithLexer('comment:"needle"'));
        $this->assertSame([], $this->searchWithLexer('comment:"admin needle"'));

        $_SESSION['user'] = ['id' => 3, 'role' => Role::APP_MANAGER, 'username' => 'manager'];
        $this->assertSame([1, 2], $this->searchWithLexer('comment:"needle"'));

        $_SESSION['user'] = ['id' => 1, 'role' => Role::APP_ADMIN, 'username' => 'admin'];
        $this->assertSame([1, 2, 3], $this->searchWithLexer('comment:"needle"'));
        $this->assertSame([3], $this->searchWithLexer('comment:"admin needle"'));
    }

    private function createCommentsWithEachVisibility(): void
    {
        $taskCreation = new TaskCreationModel($this->container);
        $commentModel = new CommentModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Test']));
        $this->assertEquals(1, $taskCreation->create(['title' => 'Task 1', 'project_id' => 1]));
        $this->assertEquals(2, $taskCreation->create(['title' => 'Task 2', 'project_id' => 1]));
        $this->assertEquals(3, $taskCreation->create(['title' => 'Task 3', 'project_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'user_id' => 1, 'comment' => 'user needle', 'visibility' => Role::APP_USER]));
        $this->assertEquals(2, $commentModel->create(['task_id' => 2, 'user_id' => 1, 'comment' => 'manager needle', 'visibility' => Role::APP_MANAGER]));
        $this->assertEquals(3, $commentModel->create(['task_id' => 3, 'user_id' => 1, 'comment' => 'admin needle', 'visibility' => Role::APP_ADMIN]));
    }

    private function search(string $value, $role)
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

    private function searchWithLexer(string $search)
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
