<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class TaskTagProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My project with tasks and tags';

    public function testAll(): void
    {
        $this->assertCreateTeamProject();
        $this->assertCreateTask();
        $this->assertSetTaskTags();
        $this->assertGetTaskTags();
        $this->assertCreateTaskWithTags();
        $this->assertUpdateTaskWithTags();
    }

    public function assertSetTaskTags(): void
    {
        $this->assertTrue($this->app->setTaskTags($this->projectId, $this->taskId, ['tag1', 'tag2']));
    }

    public function assertGetTaskTags(): void
    {
        $tags = $this->app->getTaskTags($this->taskId);
        $this->assertEquals(['tag1', 'tag2'], array_values($tags));
    }

    public function assertCreateTaskWithTags(): void
    {
        $this->taskId = $this->app->createTask([
            'title' => $this->taskTitle,
            'project_id' => $this->projectId,
            'tags' => ['tag A', 'tag B'],
        ]);

        $this->assertNotFalse($this->taskId);

        $tags = $this->app->getTaskTags($this->taskId);
        $this->assertEquals(['tag A', 'tag B'], array_values($tags));
    }

    public function assertUpdateTaskWithTags(): void
    {
        $this->assertTrue($this->app->updateTask([
            'id' => $this->taskId,
            'tags' => ['tag C'],
        ]));

        $tags = $this->app->getTaskTags($this->taskId);
        $this->assertEquals(['tag C'], array_values($tags));
    }

    public function testSetTaskTagsCannotModifyTaskFromAnotherProjectWithForgedProjectId(): void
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
        $this->assertTrue($this->manager->addProjectUser($projectIdB, $this->userUserId, 'project-member'));

        $taskIdB = $this->manager->createTask(['title' => 'Project B task', 'project_id' => $projectIdB]);
        $this->assertNotFalse($taskIdB);

        $this->assertFalse($this->user->setTaskTags($projectIdA, $taskIdB, ['injected-tag']));
        $this->assertEmpty((array) $this->manager->getTaskTags($taskIdB));
        $this->assertEmpty($this->manager->getTagsByProject($projectIdA));
    }
}
