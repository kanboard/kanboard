<?php

declare(strict_types=1);

namespace KanboardTests\units\Api\Procedure;

use Kanboard\Api\Procedure\ColumnProcedure;
use Kanboard\Model\ColumnModel;
use Kanboard\Model\ProjectModel;
use KanboardTests\units\Base;

class ColumnProcedureTest extends Base
{
    public function testUpdateColumnKeepsSettingsThatAreNotGiven(): void
    {
        $projectModel = new ProjectModel($this->container);
        $columnModel = new ColumnModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'UnitTest']));
        $this->assertTrue($columnModel->update(3, 'Work in progress', 3, 'Only reviewed work', 1));

        $this->assertTrue((new ColumnProcedure($this->container))->updateColumn(3, 'Doing'));

        $column = $columnModel->getById(3);
        $this->assertEquals('Doing', $column['title']);
        $this->assertEquals(3, $column['task_limit']);
        $this->assertEquals('Only reviewed work', $column['description']);
        $this->assertEquals(1, $column['hide_in_dashboard']);
    }

    public function testUpdateColumnChangesGivenSettings(): void
    {
        $projectModel = new ProjectModel($this->container);
        $columnModel = new ColumnModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'UnitTest']));
        $this->assertTrue($columnModel->update(3, 'Work in progress', 3, 'Only reviewed work', 1));

        $this->assertTrue((new ColumnProcedure($this->container))->updateColumn(3, 'Doing', 0, ''));

        $column = $columnModel->getById(3);
        $this->assertEquals('Doing', $column['title']);
        $this->assertEquals(0, $column['task_limit']);
        $this->assertEquals('', $column['description']);
        $this->assertEquals(1, $column['hide_in_dashboard']);
    }

    public function testUpdateColumnRejectsEmptyTitle(): void
    {
        $projectModel = new ProjectModel($this->container);
        $columnModel = new ColumnModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'UnitTest']));

        $this->assertFalse((new ColumnProcedure($this->container))->updateColumn(3, ''));

        $column = $columnModel->getById(3);
        $this->assertEquals('Work in progress', $column['title']);
    }
}
