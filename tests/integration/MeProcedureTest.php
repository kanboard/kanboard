<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class MeProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My private project';

    public function testAll(): void
    {
        $this->assertGetMe();
        $this->assertCreateMyPrivateProject();
        $this->assertGetMyProjectsList();
        $this->assertGetMyProjects();
        $this->assertCreateTask();
        $this->assertGetMyDashboard();
        $this->assertGetMyActivityStream();
    }

    public function assertGetMe(): void
    {
        $profile = $this->user->getMe();
        $this->assertEquals('user', $profile['username']);
        $this->assertEquals('app-user', $profile['role']);
    }

    public function assertCreateMyPrivateProject(): void
    {
        $this->projectId = $this->user->createMyPrivateProject($this->projectName);
        $this->assertNotFalse($this->projectId);
    }

    public function assertGetMyProjectsList(): void
    {
        $projects = $this->user->getMyProjectsList();
        $this->assertNotEmpty($projects);
        $this->assertEquals($this->projectName, $projects[$this->projectId]);
    }

    public function assertGetMyProjects(): void
    {
        $projects = $this->user->getMyProjects();
        $this->assertNotEmpty($projects);
    }

    public function assertCreateTask(): void
    {
        $taskId = $this->user->createTask(['title' => 'My task', 'project_id' => $this->projectId, 'owner_id' => $this->userUserId]);
        $this->assertNotFalse($taskId);
    }

    public function assertGetMyDashboard(): void
    {
        $dashboard = $this->user->getMyDashboard();
        $this->assertNotEmpty($dashboard);
        $this->assertEquals('My task', $dashboard[0]['title']);
    }

    public function assertGetMyActivityStream(): void
    {
        $activity = $this->user->getMyActivityStream();
        $this->assertNotEmpty($activity);
    }
}
