<?php

declare(strict_types=1);

namespace KanboardTests\units\Api\Procedure;

use Kanboard\Api\Procedure\SubtaskTimeTrackingProcedure;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\SubtaskModel;
use Kanboard\Model\SubtaskTimeTrackingModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\UserModel;
use KanboardTests\units\Base;

class SubtaskTimeTrackingProcedureTest extends Base
{
    public function testSetSubtaskStartTimeForOwnUser(): void
    {
        $this->createSubtaskAndLogInAsMember();

        $this->assertTrue((new SubtaskTimeTrackingProcedure($this->container))->setSubtaskStartTime(1, 2));
        $this->assertTrue((new SubtaskTimeTrackingModel($this->container))->hasTimer(1, 2));
    }

    public function testSetSubtaskStartTimeRefusesAnotherUser(): void
    {
        $this->createSubtaskAndLogInAsMember();
        $procedure = new SubtaskTimeTrackingProcedure($this->container);

        $this->assertFalse($procedure->setSubtaskStartTime(1, 1));
        $this->assertFalse($procedure->setSubtaskStartTime(1, '1'));
        $this->assertFalse($procedure->setSubtaskStartTime(1, true));
        $this->assertFalse((new SubtaskTimeTrackingModel($this->container))->hasTimer(1, 1));
    }

    public function testSetSubtaskEndTimeRefusesAnotherUser(): void
    {
        $this->createSubtaskAndLogInAsMember();
        $subtaskTimeTrackingModel = new SubtaskTimeTrackingModel($this->container);

        $this->assertTrue($subtaskTimeTrackingModel->logStartTime(1, 1));
        $this->assertFalse((new SubtaskTimeTrackingProcedure($this->container))->setSubtaskEndTime(1, true));
        $this->assertTrue($subtaskTimeTrackingModel->hasTimer(1, 1));
    }

    private function createSubtaskAndLogInAsMember(): void
    {
        $userModel = new UserModel($this->container);

        $this->assertEquals(2, $userModel->create(['username' => 'member']));
        $this->assertEquals(1, (new ProjectModel($this->container))->create(['name' => 'Project']));
        $this->assertTrue((new ProjectUserRoleModel($this->container))->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertEquals(1, (new TaskCreationModel($this->container))->create(['project_id' => 1, 'title' => 'Task']));
        $this->assertEquals(1, (new SubtaskModel($this->container))->create(['task_id' => 1, 'title' => 'Subtask']));

        $_SESSION['user'] = $userModel->getById(2);
    }
}
