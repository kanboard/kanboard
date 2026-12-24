<?php

declare(strict_types=1);

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Validator\SwimlaneValidator;

class SwimlaneValidatorTest extends Base
{
    public function testValidateCreation(): void
    {
        $swimlaneValidator = new SwimlaneValidator($this->container);

        foreach (['', 0, '0', '5', 5] as $taskLimit) {
            $r = $swimlaneValidator->validateCreation(['project_id' => 1, 'name' => 'test', 'task_limit' => $taskLimit]);
            $this->assertTrue($r[0], var_export($taskLimit, true));
        }

        foreach (['1<b>', 'abc', '-1', -1, '1.5'] as $taskLimit) {
            $r = $swimlaneValidator->validateCreation(['project_id' => 1, 'name' => 'test', 'task_limit' => $taskLimit]);
            $this->assertFalse($r[0], var_export($taskLimit, true));
            $this->assertArrayHasKey('task_limit', $r[1]);
        }
    }

    public function testValidateModification(): void
    {
        $swimlaneValidator = new SwimlaneValidator($this->container);

        $r = $swimlaneValidator->validateModification(['id' => 1, 'project_id' => 1, 'name' => 'test']);
        $this->assertTrue($r[0]);

        foreach (['', 0, '0', '5', 5] as $taskLimit) {
            $r = $swimlaneValidator->validateModification(['id' => 1, 'project_id' => 1, 'name' => 'test', 'task_limit' => $taskLimit]);
            $this->assertTrue($r[0], var_export($taskLimit, true));
        }

        foreach (['1<meta http-equiv="refresh" content="1">', 'abc', '-1', -1, '1.5'] as $taskLimit) {
            $r = $swimlaneValidator->validateModification(['id' => 1, 'project_id' => 1, 'name' => 'test', 'task_limit' => $taskLimit]);
            $this->assertFalse($r[0], var_export($taskLimit, true));
            $this->assertArrayHasKey('task_limit', $r[1]);
        }
    }
}
