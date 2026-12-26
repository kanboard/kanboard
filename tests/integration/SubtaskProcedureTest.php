<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class SubtaskProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My project to test subtasks';

    public function testAll(): void
    {
        $this->assertCreateTeamProject();
        $this->assertCreateTask();
        $this->assertCreateSubtask();
        $this->assertGetSubtask();
        $this->assertUpdateSubtask();
        $this->assertGetAllSubtasks();
        $this->assertRemoveSubtask();
    }

    public function assertGetSubtask(): void
    {
        $subtask = $this->app->getSubtask($this->subtaskId);
        $this->assertEquals($this->taskId, $subtask['task_id']);
        $this->assertEquals('subtask #1', $subtask['title']);
    }

    public function assertUpdateSubtask(): void
    {
        $this->assertTrue($this->app->execute('updateSubtask', [
            'id' => $this->subtaskId,
            'task_id' => $this->taskId,
            'title' => 'test',
        ]));

        $subtask = $this->app->getSubtask($this->subtaskId);
        $this->assertEquals('test', $subtask['title']);
    }

    public function assertGetAllSubtasks(): void
    {
        $subtasks = $this->app->getAllSubtasks($this->taskId);
        $this->assertCount(1, $subtasks);
        $this->assertEquals('test', $subtasks[0]['title']);
    }

    public function assertRemoveSubtask(): void
    {
        $this->assertTrue($this->app->removeSubtask($this->subtaskId));

        $subtasks = $this->app->getAllSubtasks($this->taskId);
        $this->assertCount(0, $subtasks);
    }

    public function testUpdateSubtaskCannotModifySubtaskFromAnotherProjectWithForgedTaskId(): void
    {
        $projectIdA = $this->manager->createProject([
            'name' => 'Project A',
            'owner_id' => $this->managerUserId,
        ]);

        $projectIdB = $this->manager->createProject([
            'name' => 'Project B',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectIdA);
        $this->assertNotFalse($projectIdB);
        $this->assertTrue($this->manager->addProjectUser($projectIdA, $this->userUserId, 'project-member'));

        $taskIdA = $this->manager->createTask('Task A', $projectIdA);
        $taskIdB = $this->manager->createTask('Task B', $projectIdB);
        $subtaskIdB = $this->manager->createSubtask($taskIdB, 'Project B subtask');

        $this->assertNotFalse($taskIdA);
        $this->assertNotFalse($taskIdB);
        $this->assertNotFalse($subtaskIdB);

        $this->assertFalse($this->user->execute('updateSubtask', [
            'id' => $subtaskIdB,
            'task_id' => $taskIdA,
            'title' => 'Hacked title',
            'status' => 2,
        ]));

        $subtask = $this->manager->getSubtask($subtaskIdB);
        $this->assertEquals($taskIdB, $subtask['task_id']);
        $this->assertEquals('Project B subtask', $subtask['title']);
    }

    public function testSubtaskCannotBeAssignedToSomebodyOutsideOfTheProject(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Project with a subtask assignee',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $taskId = $this->manager->createTask('Task', $projectId);
        $this->assertNotFalse($taskId);

        // The administrator is not a member of the project
        $this->assertFalse($this->user->execute('createSubtask', [
            'task_id' => $taskId,
            'title' => 'subtask',
            'user_id' => $this->adminUserId,
        ]));

        $subtaskId = $this->user->execute('createSubtask', [
            'task_id' => $taskId,
            'title' => 'subtask',
            'user_id' => $this->userUserId,
        ]);

        $this->assertNotFalse($subtaskId);

        $this->assertFalse($this->user->execute('updateSubtask', [
            'id' => $subtaskId,
            'task_id' => $taskId,
            'user_id' => $this->adminUserId,
        ]));

        $subtask = $this->manager->getSubtask($subtaskId);
        $this->assertEquals($this->userUserId, $subtask['user_id']);
    }
}
