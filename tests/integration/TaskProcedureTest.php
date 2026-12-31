<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class TaskProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My project to test tasks';

    public function testAll(): void
    {
        $this->assertCreateTeamProject();
        $this->assertCreateTask();
        $this->assertUpdateTask();
        $this->assertGetTaskById();
        $this->assertGetTaskByReference();
        $this->assertGetAllTasks();
        $this->assertOpenCloseTask();
    }

    public function assertUpdateTask(): void
    {
        $this->assertTrue($this->app->updateTask(['id' => $this->taskId, 'color_id' => 'red']));
    }

    public function assertGetTaskById(): void
    {
        $task = $this->app->getTask($this->taskId);
        $this->assertNotNull($task);
        $this->assertEquals('red', $task['color_id']);
        $this->assertEquals($this->taskTitle, $task['title']);
        $this->assertArrayHasKey('url', $task);
    }

    public function assertGetTaskByReference(): void
    {
        $taskId = $this->app->createTask(['title' => 'task with reference', 'project_id' => $this->projectId, 'reference' => 'test']);
        $this->assertNotFalse($taskId);

        $task = $this->app->getTaskByReference($this->projectId, 'test');
        $this->assertNotNull($task);
        $this->assertEquals($taskId, $task['id']);
    }

    public function assertGetAllTasks(): void
    {
        $tasks = $this->app->getAllTasks($this->projectId);
        $this->assertIsArray($tasks);
        $this->assertNotEmpty($tasks);
        $this->assertArrayHasKey('url', $tasks[0]);
    }

    public function assertOpenCloseTask(): void
    {
        $this->assertTrue($this->app->closeTask($this->taskId));
        $this->assertTrue($this->app->openTask($this->taskId));
    }

    public function testRemoveTaskPermissions(): void
    {
        $projectId = $this->manager->createProject([
            'name' => 'Project to test task removal',
            'owner_id' => $this->managerUserId,
        ]);

        $this->assertNotFalse($projectId);
        $this->assertTrue($this->manager->addProjectUser($projectId, $this->userUserId, 'project-member'));

        $managerTaskId = $this->manager->createTask('Task created by the manager', $projectId);
        $this->assertNotFalse($managerTaskId);

        $this->assertFalse($this->user->removeTask($managerTaskId));
        $this->assertNotNull($this->app->getTask($managerTaskId));

        $userTaskId = $this->user->createTask('Task created by the user', $projectId);
        $this->assertNotFalse($userTaskId);

        $this->assertTrue($this->user->removeTask($userTaskId));
        $this->assertNull($this->app->getTask($userTaskId));

        $userTaskId = $this->user->createTask('Another task created by the user', $projectId);
        $this->assertNotFalse($userTaskId);

        $this->assertTrue($this->manager->removeTask($userTaskId));
        $this->assertNull($this->app->getTask($userTaskId));

        $this->assertTrue($this->app->removeTask($managerTaskId));
        $this->assertNull($this->app->getTask($managerTaskId));
    }
}
