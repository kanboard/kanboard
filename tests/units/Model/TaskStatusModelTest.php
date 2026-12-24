<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\SwimlaneModel;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\SubtaskTimeTrackingModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\TaskStatusModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Event\TaskEvent;

class TaskStatusModelTest extends Base
{
    public function testCloseBySwimlaneAndColumn(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $taskStatusModel = new TaskStatusModel($this->container);
        $projectModel = new ProjectModel($this->container);
        $swimlaneModel = new SwimlaneModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));
        $this->assertEquals(2, $swimlaneModel->create(1, 'Swimlane #1'));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertEquals(2, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));
        $this->assertEquals(3, $taskCreationModel->create(['title' => 'test', 'project_id' => 1, 'column_id' => 2]));
        $this->assertEquals(4, $taskCreationModel->create(['title' => 'test', 'project_id' => 1, 'swimlane_id' => 2]));
        $this->assertEquals(5, $taskCreationModel->create(['title' => 'test', 'project_id' => 1, 'is_active' => 0, 'date_completed' => strtotime('2015-01-01')]));

        $taskBefore = $taskFinderModel->getById(5);

        $this->assertEquals(2, $taskFinderModel->countByColumnAndSwimlaneId(1, 1, 1));
        $this->assertEquals(1, $taskFinderModel->countByColumnAndSwimlaneId(1, 1, 2));
        $this->assertEquals(1, $taskFinderModel->countByColumnAndSwimlaneId(1, 2, 1));

        $taskStatusModel->closeTasksBySwimlaneAndColumn(1, 1);
        $this->assertEquals(0, $taskFinderModel->countByColumnAndSwimlaneId(1, 1, 1));
        $this->assertEquals(1, $taskFinderModel->countByColumnAndSwimlaneId(1, 1, 2));
        $this->assertEquals(1, $taskFinderModel->countByColumnAndSwimlaneId(1, 2, 1));

        $taskStatusModel->closeTasksBySwimlaneAndColumn(2, 1);
        $this->assertEquals(0, $taskFinderModel->countByColumnAndSwimlaneId(1, 1, 1));
        $this->assertEquals(0, $taskFinderModel->countByColumnAndSwimlaneId(1, 1, 2));
        $this->assertEquals(1, $taskFinderModel->countByColumnAndSwimlaneId(1, 2, 1));

        $taskStatusModel->closeTasksBySwimlaneAndColumn(1, 2);
        $this->assertEquals(0, $taskFinderModel->countByColumnAndSwimlaneId(1, 1, 1));
        $this->assertEquals(0, $taskFinderModel->countByColumnAndSwimlaneId(1, 1, 2));
        $this->assertEquals(0, $taskFinderModel->countByColumnAndSwimlaneId(1, 2, 1));

        $taskAfter = $taskFinderModel->getById(5);
        $this->assertEquals(strtotime('2015-01-01'), $taskAfter['date_completed']);
        $this->assertEquals($taskBefore['date_modification'], $taskAfter['date_modification']);
    }

    public function testStatus(): void
    {
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);
        $taskStatusModel = new TaskStatusModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test', 'project_id' => 1]));

        // The task must be open

        $this->assertTrue($taskStatusModel->isOpen(1));

        $task = $taskFinderModel->getById(1);
        $this->assertNotEmpty($task);
        $this->assertEquals(TaskModel::STATUS_OPEN, $task['is_active']);
        $this->assertEquals(0, $task['date_completed']);
        $this->assertEqualsWithDelta(time(), $task['date_modification'], 1, '');

        // We close the task

        $this->container['dispatcher']->addListener(TaskModel::EVENT_CLOSE, [$this, 'onTaskClose']);
        $this->container['dispatcher']->addListener(TaskModel::EVENT_OPEN, [$this, 'onTaskOpen']);

        $this->assertTrue($taskStatusModel->close(1));
        $this->assertTrue($taskStatusModel->isClosed(1));

        $task = $taskFinderModel->getById(1);
        $this->assertNotEmpty($task);
        $this->assertEquals(TaskModel::STATUS_CLOSED, $task['is_active']);
        $this->assertEqualsWithDelta(time(), $task['date_completed'], 1, 'Bad completion timestamp');
        $this->assertEqualsWithDelta(time(), $task['date_modification'], 1, 'Bad modification timestamp');

        // We open the task again

        $this->assertTrue($taskStatusModel->open(1));
        $this->assertTrue($taskStatusModel->isOpen(1));

        $task = $taskFinderModel->getById(1);
        $this->assertNotEmpty($task);
        $this->assertEquals(TaskModel::STATUS_OPEN, $task['is_active']);
        $this->assertEquals(0, $task['date_completed']);
        $this->assertEqualsWithDelta(time(), $task['date_modification'], 1, '');

        $called = $this->container['dispatcher']->getCalledListeners();
        $this->assertCount(2, $called);
    }

    public function onTaskOpen($event): void
    {
        $this->assertInstanceOf(TaskEvent::class, $event);
        $this->assertArrayHasKey('task_id', $event);
        $this->assertNotEmpty($event['task_id']);
    }

    public function onTaskClose($event): void
    {
        $this->assertInstanceOf(TaskEvent::class, $event);
        $this->assertArrayHasKey('task_id', $event);
        $this->assertNotEmpty($event['task_id']);
    }

    public function testCloseStopsAutomaticSubtaskTimer(): void
    {
        $this->container['configModel']->save(['subtask_time_tracking' => '1']);
        $this->container['memoryCache']->flush();
        $projectId = $this->container['projectModel']->create(['name' => 'test']);
        $taskId = $this->container['taskCreationModel']->create(['title' => 'task', 'project_id' => $projectId]);
        $subtaskId = $this->container['subtaskModel']->create(['title' => 'subtask', 'task_id' => $taskId, 'user_id' => 1]);

        $this->assertEquals(SubtaskModel::STATUS_INPROGRESS, $this->container['subtaskStatusModel']->toggleStatus($subtaskId));
        $this->assertTrue($this->container['subtaskTimeTrackingModel']->hasTimer($subtaskId, 1));
        $this->container['db']->table(SubtaskTimeTrackingModel::TABLE)->eq('subtask_id', $subtaskId)->update(['start' => time() - 3600]);

        $this->assertTrue($this->container['taskStatusModel']->close($taskId));
        $timer = $this->container['db']->table(SubtaskTimeTrackingModel::TABLE)->eq('subtask_id', $subtaskId)->findOne();
        $this->assertGreaterThan(0, $timer['end']);
        $this->assertEquals(1, $timer['time_spent']);
        $this->assertEquals(1, $this->container['subtaskModel']->getById($subtaskId)['time_spent']);
        $this->assertEquals(1, $this->container['taskFinderModel']->getById($taskId)['time_spent']);
    }

    public function testCloseStopsOnlyManualTimersForThisTask(): void
    {
        $this->container['configModel']->save(['subtask_time_tracking' => '0']);
        $this->container['memoryCache']->flush();
        $timers = $this->container['subtaskTimeTrackingModel'];
        $subtasks = $this->container['subtaskModel'];
        $projectId = $this->container['projectModel']->create(['name' => 'test']);
        $taskId = $this->container['taskCreationModel']->create(['title' => 'task', 'project_id' => $projectId]);
        $otherTaskId = $this->container['taskCreationModel']->create(['title' => 'other', 'project_id' => $projectId]);
        $first = $subtasks->create(['title' => 'first', 'task_id' => $taskId, 'time_spent' => 2]);
        $second = $subtasks->create(['title' => 'second', 'task_id' => $taskId]);
        $other = $subtasks->create(['title' => 'other', 'task_id' => $otherTaskId]);

        foreach ([$first, $second, $other] as $subtaskId) {
            $this->assertTrue($timers->logStartTime($subtaskId, 1));
        }
        $this->container['db']->table(SubtaskTimeTrackingModel::TABLE)->eq('end', 0)->update(['start' => time() - 3600]);

        $this->assertTrue($this->container['taskStatusModel']->close($taskId));
        $this->assertFalse($timers->hasTimer($first, 1));
        $this->assertFalse($timers->hasTimer($second, 1));
        $this->assertTrue($timers->hasTimer($other, 1));
        $this->assertEquals(3, $subtasks->getById($first)['time_spent']);
        $this->assertEquals(1, $subtasks->getById($second)['time_spent']);
        $this->assertEquals(4, $this->container['taskFinderModel']->getById($taskId)['time_spent']);
    }

    public function testThatAllSubtasksAreClosed(): void
    {
        $taskStatusModel = new TaskStatusModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $subtaskModel = new SubtaskModel($this->container);
        $projectModel = new ProjectModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'test1']));
        $this->assertEquals(1, $taskCreationModel->create(['title' => 'test 1', 'project_id' => 1]));

        $this->assertEquals(1, $subtaskModel->create(['title' => 'subtask #1', 'task_id' => 1]));
        $this->assertEquals(2, $subtaskModel->create(['title' => 'subtask #2', 'task_id' => 1]));

        $this->assertTrue($taskStatusModel->close(1));

        $subtasks = $subtaskModel->getAll(1);
        $this->assertNotEmpty($subtasks);

        foreach ($subtasks as $subtask) {
            $this->assertEquals(SubtaskModel::STATUS_DONE, $subtask['status']);
        }
    }
}
