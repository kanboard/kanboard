<?php

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\ProjectUserRoleModel;
use Kanboard\Model\TaskCreationModel;
use Kanboard\Model\TaskFinderModel;
use Kanboard\Model\UserModel;
use Kanboard\Validator\TaskValidator;

class TaskValidatorTest extends Base
{
    public function testValidationEmailCreation(): void
    {
        $taskValidator = new TaskValidator($this->container);

        $result = $taskValidator->validateEmailCreation(['emails' => 'test@localhost', 'subject' => 'test']);
        $this->assertTrue($result[0]);

        $result = $taskValidator->validateEmailCreation(['subject' => 'test']);
        $this->assertFalse($result[0]);

        $result = $taskValidator->validateEmailCreation(['emails' => 'test@localhost, test@localhost']);
        $this->assertFalse($result[0]);
    }

    public function testRequiredFields(): void
    {
        $taskValidator = new TaskValidator($this->container);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test']);
        $this->assertTrue($result[0]);

        $result = $taskValidator->validateCreation(['project_id' => 1]);
        $this->assertFalse($result[0]);

        $result = $taskValidator->validateCreation(['title' => 'test']);
        $this->assertFalse($result[0]);
    }

    public function testApiModificationTitle(): void
    {
        $taskValidator = new TaskValidator($this->container);

        $this->assertTrue($taskValidator->validateApiModification(['id' => 1])[0]);
        $this->assertTrue($taskValidator->validateApiModification(['id' => 1, 'title' => 'test'])[0]);

        list($valid, $errors) = $taskValidator->validateApiModification(['id' => 1, 'title' => '']);
        $this->assertFalse($valid);
        $this->assertArrayHasKey('title', $errors);
    }

    public function testRangeFields(): void
    {
        $taskValidator = new TaskValidator($this->container);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'score' => 2147483647]);
        $this->assertTrue($result[0]);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'score' => -2147483647]);
        $this->assertTrue($result[0]);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'score' => 0]);
        $this->assertTrue($result[0]);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'score' => 2147483648]);
        $this->assertFalse($result[0]);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'score' => -2147483648]);
        $this->assertFalse($result[0]);
    }

    public function testSwimlaneIdField(): void
    {
        $taskValidator = new TaskValidator($this->container);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'swimlane_id' => 1]);
        $this->assertTrue($result[0]);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'swimlane_id' => 0]);
        $this->assertFalse($result[0]);
    }

    public function testStartAndDueDateFields(): void
    {
        $taskValidator = new TaskValidator($this->container);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '09/11/2017 10:50', 'date_started' => '09/11/2017 9:50']);
        $this->assertTrue($result[0]);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '09/11/2017 10:50', 'date_started' => '09/11/2017 10:50']);
        $this->assertTrue($result[0]);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '09/11/2017 10:50', 'date_started' => '09/11/2017 11:50']);
        $this->assertFalse($result[0]);

        // Due date without a time
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '09/11/2017', 'date_started' => '09/11/2017 11:50']);
        $this->assertTrue($result[0]);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '09/11/2017', 'date_started' => '09/11/2017']);
        $this->assertTrue($result[0]);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '09/11/2017', 'date_started' => '09/12/2017 11:50']);
        $this->assertFalse($result[0]);

        // date_due
        // ISO dates
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '2017-02-01']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '2017-02-01 13:15']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '2017-02-01 1:15 pm']);
        $this->assertFalse($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '2017_02_01']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '2017_02_01 13:15']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '2017_02_01 1:15 am']);
        $this->assertFalse($result[0]);

        // d/m/Y dates
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '02/01/2017']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '02/01/2017 13:15']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '02/01/2017 1:15 pm']);
        $this->assertFalse($result[0]);

        // date_started
        // ISO dates
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_started' => '2017-02-01']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_started' => '2017-02-01 13:15']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_started' => '2017-02-01 1:15 pm']);
        $this->assertFalse($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_started' => '2017_02_01']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_started' => '2017_02_01 13:15']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_started' => '2017_02_01 1:15 pm']);
        $this->assertFalse($result[0]);

        // d/m/Y dates
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_started' => '02/01/2017']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_started' => '02/01/2017 13:15']);
        $this->assertTrue($result[0]);
        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_started' => '02/01/2017 1:15 pm']);
        $this->assertFalse($result[0]);
    }

    public function testDueDateWithoutTimeWhenDayHasNoMidnight(): void
    {
        // Clocks go from 00:00 to 01:00 on that day
        date_default_timezone_set('America/Santiago');

        $taskValidator = new TaskValidator($this->container);

        $result = $taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'date_due' => '2026-09-06', 'date_started' => '2026-09-06 11:50']);
        $this->assertTrue($result[0]);
    }

    public function testModificationFromAnotherTimezone(): void
    {
        $taskValidator = new TaskValidator($this->container);
        $projectModel = new ProjectModel($this->container);
        $taskCreationModel = new TaskCreationModel($this->container);
        $taskFinderModel = new TaskFinderModel($this->container);

        date_default_timezone_set('America/New_York');
        $this->assertEquals(1, $projectModel->create(['name' => 'Project #1']));
        $this->assertEquals(1, $taskCreationModel->create(['project_id' => 1, 'title' => 'test', 'date_started' => strtotime('2026-12-28 10:15:30'), 'date_due' => '2026-12-28']));

        date_default_timezone_set('Europe/Paris');
        $values = $this->container['dateParser']->format($taskFinderModel->getById(1), ['date_started', 'date_due'], 'm/d/Y H:i');
        $values['title'] = 'new title';

        $this->assertEquals('12/28/2026 16:15', $values['date_started']);
        $this->assertEquals('12/28/2026 06:00', $values['date_due']);
        $this->assertTrue($taskValidator->validateModification($values)[0]);
        $this->assertTrue($taskValidator->validateApiModification($values)[0]);

        $values['date_started'] = '12/28/2026 16:16';
        $this->assertFalse($taskValidator->validateModification($values)[0]);
        $this->assertFalse($taskValidator->validateApiModification($values)[0]);
    }

    public function testValidateAssignee(): void
    {
        $taskValidator = new TaskValidator($this->container);
        $projectModel = new ProjectModel($this->container);
        $projectUserRoleModel = new ProjectUserRoleModel($this->container);
        $userModel = new UserModel($this->container);

        $this->assertEquals(1, $projectModel->create(['name' => 'Project #1']));
        $this->assertEquals(2, $userModel->create(['username' => 'member']));
        $this->assertEquals(3, $userModel->create(['username' => 'viewer']));
        $this->assertEquals(4, $userModel->create(['username' => 'outsider']));
        $this->assertEquals(5, $userModel->create(['username' => 'inactive', 'is_active' => 0]));
        $this->assertTrue($projectUserRoleModel->addUser(1, 2, Role::PROJECT_MEMBER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 3, Role::PROJECT_VIEWER));
        $this->assertTrue($projectUserRoleModel->addUser(1, 5, Role::PROJECT_MEMBER));

        $this->assertTrue($taskValidator->validateAssignee(['project_id' => 1])[0]);
        $this->assertTrue($taskValidator->validateAssignee(['project_id' => 1, 'owner_id' => 0])[0]);
        $this->assertTrue($taskValidator->validateAssignee(['project_id' => 1, 'owner_id' => 2])[0]);

        foreach ([3, 4, 5, 999] as $userId) {
            list($valid, $errors) = $taskValidator->validateAssignee(['project_id' => 1, 'owner_id' => $userId]);
            $this->assertFalse($valid);
            $this->assertArrayHasKey('owner_id', $errors);
        }

        $this->assertFalse($taskValidator->validateAssignee(['owner_id' => 2])[0]);

        $this->assertTrue($taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'owner_id' => 2])[0]);
        $this->assertFalse($taskValidator->validateCreation(['project_id' => 1, 'title' => 'test', 'owner_id' => 4])[0]);

        $values = ['project_id' => 1, 'tasks' => 'test', 'column_id' => 1, 'swimlane_id' => 1];
        $this->assertTrue($taskValidator->validateBulkCreation($values + ['owner_id' => 2])[0]);
        $this->assertFalse($taskValidator->validateBulkCreation($values + ['owner_id' => 4])[0]);
    }
}
