<?php

namespace KanboardTests\units\Import;

use Kanboard\Core\Security\Role;
use Kanboard\Core\Translator;
use Kanboard\Import\TaskImport;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class TaskImportTest extends Base
{
    public function testImportOnlyAssignsProjectMembers(): void
    {
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'manager']));
        $this->assertEquals(3, $userModel->create(['username' => 'member']));
        $this->assertEquals(4, $userModel->create(['username' => 'viewer']));
        $this->assertEquals(5, $userModel->create(['username' => 'outsider']));

        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MANAGER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 4, Role::PROJECT_VIEWER));

        $_SESSION['user'] = [
            'id' => 2,
            'role' => Role::APP_USER,
            'username' => 'manager',
        ];

        $taskImport = new TaskImport($this->container);
        $taskImport->setProjectId(1);

        $taskImport->importTask($this->buildRow('Task 1', 'member', 'member'), 1);
        $taskImport->importTask($this->buildRow('Task 2', 'outsider', 'outsider'), 2);
        $taskImport->importTask($this->buildRow('Task 3', 'viewer', 'viewer'), 3);
        $taskImport->importTask($this->buildRow('Task 4', 'unknown', 'unknown'), 4);

        $this->assertEquals(4, $taskImport->getNumberOfImportedTasks());

        $expected = [
            1 => ['owner_id' => 3, 'creator_id' => 3],
            2 => ['owner_id' => 0, 'creator_id' => 2],
            3 => ['owner_id' => 0, 'creator_id' => 2],
            4 => ['owner_id' => 0, 'creator_id' => 2],
        ];

        foreach ($expected as $taskId => $values) {
            $task = $this->container['taskFinderModel']->getById($taskId);
            $this->assertEquals(1, $task['project_id']);
            $this->assertEquals($values['owner_id'], $task['owner_id'], 'owner_id of task #'.$taskId);
            $this->assertEquals($values['creator_id'], $task['creator_id'], 'creator_id of task #'.$taskId);
        }
    }

    public function testImportStatus(): void
    {
        $projectModel = new ProjectModel($this->container);
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));

        $taskImport = new TaskImport($this->container);
        $taskImport->setProjectId(1);

        $rows = [
            ['Open', TaskModel::STATUS_OPEN],
            ['Closed', TaskModel::STATUS_CLOSED],
            [' closed ', TaskModel::STATUS_CLOSED],
            ['1', TaskModel::STATUS_CLOSED],
            ['yes', TaskModel::STATUS_CLOSED],
            ['true', TaskModel::STATUS_CLOSED],
            ['', TaskModel::STATUS_OPEN],
            ['0', TaskModel::STATUS_OPEN],
        ];

        foreach ($rows as $index => list($status, $isActive)) {
            $row = $this->buildRow('Task '.$index, '', '');
            $row['is_active'] = $status;
            $taskImport->importTask($row, $index + 1);

            $task = $this->container['taskFinderModel']->getById($index + 1);
            $this->assertEquals($isActive, $task['is_active'], 'is_active for '.$status);

            if ($isActive == TaskModel::STATUS_CLOSED) {
                $this->assertEquals($task['date_creation'], $task['date_completed'], 'date_completed for '.$status);
            } else {
                $this->assertEmpty($task['date_completed'], 'date_completed for '.$status);
            }
        }
    }

    public function testImportTranslatedStatus(): void
    {
        $projectModel = new ProjectModel($this->container);
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));

        $taskImport = new TaskImport($this->container);
        $taskImport->setProjectId(1);

        // Values written by the task export in French and Indonesian
        $rows = [
            ['fr_FR', 'Fermé', TaskModel::STATUS_CLOSED],
            ['fr_FR', 'Ouvert', TaskModel::STATUS_OPEN],
            ['id_ID', 'Ditutup', TaskModel::STATUS_CLOSED],
            ['id_ID', 'Terbuka', TaskModel::STATUS_OPEN],
        ];

        foreach ($rows as $index => list($locale, $status, $isActive)) {
            Translator::unload();
            Translator::load($locale);

            $row = $this->buildRow('Task '.$index, '', '');
            $row['is_active'] = $status;
            $taskImport->importTask($row, $index + 1);

            $task = $this->container['taskFinderModel']->getById($index + 1);
            $this->assertEquals($isActive, $task['is_active'], 'is_active for '.$status);
        }
    }

    public function testImportDueDateWithoutTime(): void
    {
        $projectModel = new ProjectModel($this->container);
        $this->assertEquals(1, $projectModel->create(['name' => 'Project A']));

        $taskImport = new TaskImport($this->container);
        $taskImport->setProjectId(1);

        $row = $this->buildRow('Task 1', '', '');
        $row['date_due'] = '2027-01-15';
        $taskImport->importTask($row, 1);

        $task = $this->container['taskFinderModel']->getById(1);
        $this->assertEquals('2027-01-15 00:00:00', date('Y-m-d H:i:s', $task['date_due']));
    }

    protected function tearDown(): void
    {
        Translator::unload();
        parent::tearDown();
    }

    private function buildRow(string $title, string $assignee, string $creator)
    {
        $taskImport = new TaskImport($this->container);
        $row = array_fill_keys(array_keys($taskImport->getColumnMapping()), '');
        $row['title'] = $title;
        $row['assignee'] = $assignee;
        $row['creator'] = $creator;

        return $row;
    }
}
