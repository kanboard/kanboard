<?php

declare(strict_types=1);

namespace KanboardTests\integration;

use Kanboard\Core\Security\Role;

class CommentProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My project to test comments';
    private $commentId = 0;

    public function testAll(): void
    {
        $this->assertCreateTeamProject();
        $this->assertCreateTask();
        $this->assertCreateComment();
        $this->assertUpdateComment();
        $this->assertGetAllComments();
        $this->assertRemoveComment();
    }

    public function assertCreateComment(): void
    {
        $this->commentId = $this->app->execute('createComment', [
            'task_id' => $this->taskId,
            'user_id' => 1,
            'content' => 'foobar',
            'visibility' => Role::APP_USER,
        ]);

        $this->assertNotFalse($this->commentId);
    }

    public function assertGetComment(): void
    {
        $comment = $this->app->getComment($this->commentId);
        $this->assertNotFalse($comment);
        $this->assertNotEmpty($comment);
        $this->assertEquals(1, $comment['user_id']);
        $this->assertEquals('foobar', $comment['comment']);
        $this->assertEquals($comment['date_creation'], $comment['date_modification']);
        $this->assertEquals(Role::APP_USER, $comment['role']);
    }

    public function assertUpdateComment(): void
    {
        sleep(1); // Integration test fails because its too fast
        $this->assertTrue($this->app->execute('updateComment', [
            'id' => $this->commentId,
            'content' => 'test',
        ]));

        $comment = $this->app->getComment($this->commentId);
        $this->assertEquals('test', $comment['comment']);
        $this->assertNotEquals($comment['date_creation'], $comment['date_modification']);
    }

    public function assertGetAllComments(): void
    {
        $comments = $this->app->getAllComments($this->taskId);
        $this->assertCount(1, $comments);
        $this->assertEquals('test', $comments[0]['comment']);
    }

    public function assertRemoveComment(): void
    {
        $this->assertTrue($this->app->removeComment($this->commentId));
        $this->assertFalse($this->app->removeComment($this->commentId));
    }
}
