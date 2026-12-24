<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\SubtaskStatusModel;
use Kanboard\Model\SubtaskTimeTrackingModel;
use Kanboard\Model\TaskCreationModel;
use PHPUnit\Framework\Attributes\DataProvider;

class SubtaskStatusModelTest extends Base
{
    public function testToggleStatusWithoutSession(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $subtaskModel = new SubtaskModel($this->container);
        $subtaskStatusModel = new SubtaskStatusModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test 1', 'project_id' => 1]));

        $this->assertEquals(1, $subtaskModel->create(['title' => 'subtask #1', 'task_id' => 1]));

        $subtask = $subtaskModel->getById(1);
        $this->assertNotEmpty($subtask);
        $this->assertEquals(SubtaskModel::STATUS_TODO, $subtask['status']);
        $this->assertEquals(0, $subtask['user_id']);
        $this->assertEquals(1, $subtask['task_id']);

        $this->assertEquals(SubtaskModel::STATUS_INPROGRESS, $subtaskStatusModel->toggleStatus(1));

        $subtask = $subtaskModel->getById(1);
        $this->assertNotEmpty($subtask);
        $this->assertEquals(SubtaskModel::STATUS_INPROGRESS, $subtask['status']);
        $this->assertEquals(0, $subtask['user_id']);
        $this->assertEquals(1, $subtask['task_id']);

        $this->assertEquals(SubtaskModel::STATUS_DONE, $subtaskStatusModel->toggleStatus(1));

        $subtask = $subtaskModel->getById(1);
        $this->assertNotEmpty($subtask);
        $this->assertEquals(SubtaskModel::STATUS_DONE, $subtask['status']);
        $this->assertEquals(0, $subtask['user_id']);
        $this->assertEquals(1, $subtask['task_id']);

        $this->assertEquals(SubtaskModel::STATUS_TODO, $subtaskStatusModel->toggleStatus(1));

        $subtask = $subtaskModel->getById(1);
        $this->assertNotEmpty($subtask);
        $this->assertEquals(SubtaskModel::STATUS_TODO, $subtask['status']);
        $this->assertEquals(0, $subtask['user_id']);
        $this->assertEquals(1, $subtask['task_id']);
    }

    public function testToggleStatusWithSession(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $subtaskModel = new SubtaskModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $subtaskStatusModel = new SubtaskStatusModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test 1', 'project_id' => 1]));

        $this->assertEquals(1, $subtaskModel->create(['title' => 'subtask #1', 'task_id' => 1]));

        $subtask = $subtaskModel->getById(1);
        $this->assertNotEmpty($subtask);
        $this->assertEquals(SubtaskModel::STATUS_TODO, $subtask['status']);
        $this->assertEquals(0, $subtask['user_id']);
        $this->assertEquals(1, $subtask['task_id']);

        // Set the current logged user
        $_SESSION['user'] = ['id' => 1];

        $this->assertEquals(SubtaskModel::STATUS_INPROGRESS, $subtaskStatusModel->toggleStatus(1));

        $subtask = $subtaskModel->getById(1);
        $this->assertNotEmpty($subtask);
        $this->assertEquals(SubtaskModel::STATUS_INPROGRESS, $subtask['status']);
        $this->assertEquals(1, $subtask['user_id']);
        $this->assertEquals(1, $subtask['task_id']);

        $this->assertEquals(SubtaskModel::STATUS_DONE, $subtaskStatusModel->toggleStatus(1));

        $subtask = $subtaskModel->getById(1);
        $this->assertNotEmpty($subtask);
        $this->assertEquals(SubtaskModel::STATUS_DONE, $subtask['status']);
        $this->assertEquals(1, $subtask['user_id']);
        $this->assertEquals(1, $subtask['task_id']);

        $this->assertEquals(SubtaskModel::STATUS_TODO, $subtaskStatusModel->toggleStatus(1));

        $subtask = $subtaskModel->getById(1);
        $this->assertNotEmpty($subtask);
        $this->assertEquals(SubtaskModel::STATUS_TODO, $subtask['status']);
        $this->assertEquals(1, $subtask['user_id']);
        $this->assertEquals(1, $subtask['task_id']);
    }

    public function testToggleStatusStopsTimerAfterReassignment(): void
    {
        $this->container['configModel']->save(['subtask_time_tracking' => '1']);
        $this->container['memoryCache']->flush();
        $timers = $this->container['subtaskTimeTrackingModel'];
        $subtasks = $this->container['subtaskModel'];
        $this->assertEquals(2, $this->container['userModel']->create(['username' => 'user2']));
        $projectId = $this->container['projectModel']->create(['name' => 'test']);
        $taskId = $this->container['taskCreationModel']->create(['title' => 'task', 'project_id' => $projectId]);
        $subtaskId = $subtasks->create(['title' => 'subtask', 'task_id' => $taskId, 'user_id' => 1]);

        $this->assertEquals(SubtaskModel::STATUS_INPROGRESS, $this->container['subtaskStatusModel']->toggleStatus($subtaskId));
        $this->container['db']->table(SubtaskTimeTrackingModel::TABLE)->eq('subtask_id', $subtaskId)->update(['start' => time() - 3600]);

        $this->assertTrue($subtasks->update(['id' => $subtaskId, 'task_id' => $taskId, 'user_id' => 2]));
        $this->assertFalse($timers->hasTimer($subtaskId, 1));
        $this->assertFalse($timers->hasTimer($subtaskId, 2));

        $this->assertEquals(SubtaskModel::STATUS_DONE, $this->container['subtaskStatusModel']->toggleStatus($subtaskId));
        $this->assertFalse($timers->hasTimer($subtaskId, 1));
        $this->assertFalse($timers->hasTimer($subtaskId, 2));
        $this->assertEquals(1, $subtasks->getById($subtaskId)['time_spent']);
        $this->assertEquals(1, $this->container['taskFinderModel']->getById($taskId)['time_spent']);
    }

    public function testReassignmentDoesNotRestartPausedTimer(): void
    {
        $this->container['configModel']->save(['subtask_time_tracking' => '1']);
        $this->container['memoryCache']->flush();
        $timers = $this->container['subtaskTimeTrackingModel'];
        $subtasks = $this->container['subtaskModel'];
        $this->assertEquals(2, $this->container['userModel']->create(['username' => 'user2']));
        $projectId = $this->container['projectModel']->create(['name' => 'test']);
        $taskId = $this->container['taskCreationModel']->create(['title' => 'task', 'project_id' => $projectId]);
        $subtaskId = $subtasks->create(['title' => 'subtask', 'task_id' => $taskId, 'user_id' => 1]);

        $this->assertEquals(SubtaskModel::STATUS_INPROGRESS, $this->container['subtaskStatusModel']->toggleStatus($subtaskId));
        $this->assertTrue($timers->logEndTime($subtaskId, 1));

        $this->assertTrue($subtasks->update(['id' => $subtaskId, 'task_id' => $taskId, 'user_id' => 2]));
        $this->assertEquals(SubtaskModel::STATUS_INPROGRESS, $subtasks->getById($subtaskId)['status']);
        $this->assertFalse($timers->hasTimer($subtaskId, 1));
        $this->assertFalse($timers->hasTimer($subtaskId, 2));
    }

    public static function manualTimerProvider(): array
    {
        return [
            'todo subtask' => ['1', SubtaskModel::STATUS_TODO],
            'done subtask' => ['1', SubtaskModel::STATUS_DONE],
            'automatic tracking disabled' => ['0', SubtaskModel::STATUS_INPROGRESS],
        ];
    }

    #[DataProvider('manualTimerProvider')]
    public function testReassignmentStopsManualTimer(string $automaticTracking, int $status): void
    {
        $this->container['configModel']->save(['subtask_time_tracking' => $automaticTracking]);
        $this->container['memoryCache']->flush();
        $timers = $this->container['subtaskTimeTrackingModel'];
        $subtasks = $this->container['subtaskModel'];
        $this->assertEquals(2, $this->container['userModel']->create(['username' => 'user2']));
        $projectId = $this->container['projectModel']->create(['name' => 'test']);
        $taskId = $this->container['taskCreationModel']->create(['title' => 'task', 'project_id' => $projectId]);
        $subtaskId = $subtasks->create(['title' => 'subtask', 'task_id' => $taskId, 'user_id' => 1, 'status' => $status]);

        $this->assertTrue($timers->logStartTime($subtaskId, 1));
        $this->container['db']->table(SubtaskTimeTrackingModel::TABLE)->eq('subtask_id', $subtaskId)->update(['start' => time() - 3600]);

        $this->assertTrue($subtasks->update(['id' => $subtaskId, 'task_id' => $taskId, 'user_id' => 2]));
        $this->assertFalse($timers->hasTimer($subtaskId, 1));
        $this->assertFalse($timers->hasTimer($subtaskId, 2));
        $this->assertEquals($status, $subtasks->getById($subtaskId)['status']);
        $this->assertEquals(1, $subtasks->getById($subtaskId)['time_spent']);
        $this->assertEquals(1, $this->container['taskFinderModel']->getById($taskId)['time_spent']);
    }

    public function testCloseAll(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $subtaskModel = new SubtaskModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $subtaskStatusModel = new SubtaskStatusModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test 1', 'project_id' => 1]));

        $this->assertEquals(1, $subtaskModel->create(['title' => 'subtask #1', 'task_id' => 1]));
        $this->assertEquals(2, $subtaskModel->create(['title' => 'subtask #2', 'task_id' => 1]));

        $this->assertTrue($subtaskStatusModel->closeAll(1));

        $subtasks = $subtaskModel->getAll(1);
        $this->assertNotEmpty($subtasks);

        foreach ($subtasks as $subtask) {
            $this->assertEquals(SubtaskModel::STATUS_DONE, $subtask['status']);
        }
    }
}
