<?php

declare(strict_types=1);

namespace KanboardTests\integration;

class ActionProcedureTest extends BaseProcedureTest
{
    protected $projectName = 'My project to test actions';

    public function testGetAvailableActions(): void
    {
        $actions = $this->app->getAvailableActions();
        $this->assertNotEmpty($actions);
        $this->assertIsArray($actions);
        $this->assertArrayHasKey('\Kanboard\Action\TaskCloseColumn', $actions);
    }

    public function testGetAvailableActionEvents(): void
    {
        $events = $this->app->getAvailableActionEvents();
        $this->assertNotEmpty($events);
        $this->assertIsArray($events);
        $this->assertArrayHasKey('task.move.column', $events);
    }

    public function testGetCompatibleActionEvents(): void
    {
        $events = $this->app->getCompatibleActionEvents('\Kanboard\Action\TaskCloseColumn');
        $this->assertNotEmpty($events);
        $this->assertIsArray($events);
        $this->assertArrayHasKey('task.move.column', $events);
    }

    public function testCRUD(): void
    {
        $this->assertCreateTeamProject();
        $this->assertCreateAction();
        $this->assertGetActions();
        $this->assertRemoveAction();
    }

    public function assertCreateAction(): void
    {
        $columns = $this->app->getColumns($this->projectId);
        $this->assertNotEmpty($columns);

        $actionId = $this->app->createAction($this->projectId, 'task.move.column', '\Kanboard\Action\TaskCloseColumn', ['column_id' => $columns[0]['id']]);
        $this->assertNotFalse($actionId);
        $this->assertTrue($actionId > 0);
    }

    public function assertGetActions(): void
    {
        $actions = $this->app->getActions($this->projectId);
        $this->assertNotEmpty($actions);
        $this->assertIsArray($actions);
        $this->assertArrayHasKey('id', $actions[0]);
        $this->assertArrayHasKey('project_id', $actions[0]);
        $this->assertArrayHasKey('event_name', $actions[0]);
        $this->assertArrayHasKey('action_name', $actions[0]);
        $this->assertArrayHasKey('params', $actions[0]);
        $this->assertArrayHasKey('column_id', $actions[0]['params']);
    }

    public function assertRemoveAction(): void
    {
        $columns = $this->app->getColumns($this->projectId);
        $actionId = $this->app->createAction($this->projectId, 'task.move.column', '\Kanboard\Action\TaskCloseColumn', ['column_id' => $columns[0]['id']]);
        $this->assertTrue($this->app->removeAction($actionId));
    }
}
