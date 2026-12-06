<?php

namespace KanboardTests\integration;

class TaskProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My project to test tasks';

    public function testAll()
    {
        $this->assertCreateTeamProject();
        $this->assertCreateTask();
        $this->assertUpdateTask();
        $this->assertGetTaskById();
        $this->assertGetTaskByReference();
        $this->assertGetAllTasks();
        $this->assertOpenCloseTask();
    }

    public function assertUpdateTask()
    {
        $this->assertTrue($this->app->updateTask(array('id' => $this->taskId, 'color_id' => 'red')));
    }

    public function assertGetTaskById()
    {
        $task = $this->app->getTask($this->taskId);
        $this->assertNotNull($task);
        $this->assertEquals('red', $task['color_id']);
        $this->assertEquals($this->taskTitle, $task['title']);
        $this->assertArrayHasKey('url', $task);
    }

    public function assertGetTaskByReference()
    {
        $taskId = $this->app->createTask(array('title' => 'task with reference', 'project_id' => $this->projectId, 'reference' => 'test'));
        $this->assertNotFalse($taskId);

        $task = $this->app->getTaskByReference($this->projectId, 'test');
        $this->assertNotNull($task);
        $this->assertEquals($taskId, $task['id']);
    }

    public function assertGetAllTasks()
    {
        $tasks = $this->app->getAllTasks($this->projectId);
        $this->assertIsArray($tasks);
        $this->assertNotEmpty($tasks);
        $this->assertArrayHasKey('url', $tasks[0]);
    }

    public function assertOpenCloseTask()
    {
        $this->assertTrue($this->app->closeTask($this->taskId));
        $this->assertTrue($this->app->openTask($this->taskId));
    }

    public function testRemoveTaskPermissions()
    {
        $projectId = $this->manager->createProject(array(
            'name' => 'Project to test task removal',
            'owner_id' => $this->managerUserId,
        ));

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
