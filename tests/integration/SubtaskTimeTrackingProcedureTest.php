<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class SubtaskTimeTrackingProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My project to test subtask time tracking';

    public function testAll(): void
    {
        $this->assertCreateTeamProject();
        $this->assertCreateTask();
        $this->assertCreateSubtask();
        $this->assertHasNoTimer();
        $this->assertStartTimer();
        $this->assertHasTimer();
        $this->assertStopTimer();
        $this->assertHasNoTimer();
        $this->assertGetSubtaskTimeSpent();
    }

    public function assertHasNoTimer(): void
    {
        $this->assertFalse($this->app->hasSubtaskTimer($this->subtaskId, $this->userUserId));
    }

    public function assertHasTimer(): void
    {
        $this->assertTrue($this->app->hasSubtaskTimer($this->subtaskId, $this->userUserId));
    }

    public function assertStartTimer(): void
    {
        $this->assertTrue($this->app->setSubtaskStartTime($this->subtaskId, $this->userUserId));
    }

    public function assertStopTimer(): void
    {
        $this->assertTrue($this->app->setSubtaskEndTime($this->subtaskId, $this->userUserId));
    }

    public function assertGetSubtaskTimeSpent(): void
    {
        $this->assertEquals(0, $this->app->getSubtaskTimeSpent($this->subtaskId, $this->userUserId));
    }
}
