<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\CommentModel;

class CommentModelTest extends Base
{
    public function testCreate(): void
    {
        $commentModel = new CommentModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1, 'column_id' => 3, 'owner_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'comment' => 'bla bla', 'user_id' => 1]));
        $this->assertEquals(2, $commentModel->create(['task_id' => 1, 'comment' => 'bla bla']));

        $comment = $commentModel->getById(1);
        $this->assertNotEmpty($comment);
        $this->assertEquals('bla bla', $comment['comment']);
        $this->assertEquals(1, $comment['task_id']);
        $this->assertEquals(1, $comment['user_id']);
        $this->assertEquals('admin', $comment['username']);
        $this->assertEqualsWithDelta(time(), $comment['date_creation'], 3, '');
        $this->assertEqualsWithDelta(time(), $comment['date_modification'], 3, '');

        $comment = $commentModel->getById(2);
        $this->assertNotEmpty($comment);
        $this->assertEquals('bla bla', $comment['comment']);
        $this->assertEquals(1, $comment['task_id']);
        $this->assertEquals(0, $comment['user_id']);
        $this->assertEquals('', $comment['username']);
        $this->assertEqualsWithDelta(time(), $comment['date_creation'], 3, '');
        $this->assertEqualsWithDelta(time(), $comment['date_modification'], 3, '');
    }

    public function testGetAll(): void
    {
        $commentModel = new CommentModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1, 'column_id' => 3, 'owner_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'comment' => 'c1', 'user_id' => 1]));
        $this->assertEquals(2, $commentModel->create(['task_id' => 1, 'comment' => 'c2', 'user_id' => 1]));
        $this->assertEquals(3, $commentModel->create(['task_id' => 1, 'comment' => 'c3', 'user_id' => 1]));

        $comments = $commentModel->getAll(1);

        $this->assertNotEmpty($comments);
        $this->assertEquals(3, count($comments));
        $this->assertEquals(1, $comments[0]['id']);
        $this->assertEquals(2, $comments[1]['id']);
        $this->assertEquals(3, $comments[2]['id']);

        $this->assertEquals(3, $commentModel->count(1));
    }

    public function testUpdate(): void
    {
        $commentModel = new CommentModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1, 'column_id' => 3, 'owner_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'comment' => 'c1', 'user_id' => 1]));
        $this->assertTrue($commentModel->update(['id' => 1, 'comment' => 'bla']));

        $comment = $commentModel->getById(1);
        $this->assertNotEmpty($comment);
        $this->assertEquals('bla', $comment['comment']);
        $this->assertEqualsWithDelta(time(), $comment['date_modification'], 3, '');
    }

    public function testRemove(): void
    {
        $commentModel = new CommentModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1, 'column_id' => 3, 'owner_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'comment' => 'c1', 'user_id' => 1]));

        $this->assertTrue($commentModel->remove(1));
        $this->assertFalse($commentModel->remove(1));
        $this->assertFalse($commentModel->remove(1111));
    }

    public function testGetProjectId(): void
    {
        $commentModel = new CommentModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1, 'column_id' => 3, 'owner_id' => 1]));
        $this->assertEquals(1, $commentModel->create(['task_id' => 1, 'comment' => 'c1', 'user_id' => 1]));

        $this->assertEquals(1, $commentModel->getProjectId(1));
        $this->assertSame(0, $commentModel->getProjectId(2));
    }

    public function testGetVisibilitiesByRole(): void
    {
        $this->assertSame([Role::APP_USER, Role::APP_MANAGER, Role::APP_ADMIN], CommentModel::getVisibilitiesByRole(Role::APP_ADMIN));
        $this->assertSame([Role::APP_USER, Role::APP_MANAGER], CommentModel::getVisibilitiesByRole(Role::APP_MANAGER));
        $this->assertSame([Role::APP_USER], CommentModel::getVisibilitiesByRole(Role::APP_USER));
        $this->assertSame([Role::APP_USER], CommentModel::getVisibilitiesByRole(''));
        $this->assertSame([Role::APP_USER], CommentModel::getVisibilitiesByRole(null));
        $this->assertSame([Role::APP_USER], CommentModel::getVisibilitiesByRole('unknown'));
        $this->assertSame([Role::APP_USER], CommentModel::getVisibilitiesByRole(true));
    }
}
