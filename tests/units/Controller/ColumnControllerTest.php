<?php

declare(strict_types=1);

namespace KanboardTests\units\Controller;

use Kanboard\Controller\ColumnController;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Http\Response;
use Kanboard\Model\ColumnModel;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\TaskStatusModel;
use KanboardTests\units\Base;

class ColumnControllerTest extends Base
{
    public function testRemoveColumnWithOpenTask(): void
    {
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Project']));
        $this->assertEquals(1, (new TaskCreationModel($this->container))->create(['title' => 'Task', 'project_id' => 1, 'column_id' => 2]));

        $this->removeColumn(2);

        $this->assertNotEmpty((new ColumnModel($this->container))->getById(2));
        $this->assertNotEmpty((new TaskFinderModel($this->container))->getById(1));
    }

    public function testRemoveColumnWithClosedTask(): void
    {
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Project']));
        $this->assertEquals(1, (new TaskCreationModel($this->container))->create(['title' => 'Task', 'project_id' => 1, 'column_id' => 2]));
        $this->assertTrue((new TaskStatusModel($this->container))->close(1));

        $this->removeColumn(2);

        $this->assertNotEmpty((new ColumnModel($this->container))->getById(2));
        $this->assertNotEmpty((new TaskFinderModel($this->container))->getById(1));
    }

    public function testRemoveEmptyColumn(): void
    {
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Project']));
        $this->assertEquals(1, (new TaskCreationModel($this->container))->create(['title' => 'Task', 'project_id' => 1, 'column_id' => 1]));

        $this->removeColumn(2);

        $this->assertEmpty((new ColumnModel($this->container))->getById(2));
        $this->assertNotEmpty((new TaskFinderModel($this->container))->getById(1));
    }

    private function removeColumn(int $columnId): void
    {
        $this->container['request'] = new Request(
            $this->container,
            [],
            ['project_id' => 1, 'column_id' => $columnId, 'csrf_token' => $this->container['token']->getCSRFToken()]
        );

        $this->container['response'] = $this->getMockBuilder(Response::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['redirect'])
            ->getMock();
        $this->container['response']->expects($this->once())->method('redirect');

        (new ColumnController($this->container))->remove();
    }
}
