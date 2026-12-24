<?php

declare(strict_types=1);

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Validator\CustomFilterValidator;

class CustomFilterValidatorTest extends Base
{
    public function testValidateCreation(): void
    {
        $customFilterValidator = new CustomFilterValidator($this->container);

        // Validate creation
        $r = $customFilterValidator->validateCreation(['filter' => 'test', 'name' => 'test', 'user_id' => 1, 'project_id' => 1, 'is_shared' => 0]);
        $this->assertTrue($r[0]);

        $r = $customFilterValidator->validateCreation(['filter' => str_repeat('a', 65536), 'name' => 'test', 'user_id' => 1, 'project_id' => 1, 'is_shared' => 0]);
        $this->assertFalse($r[0]);

        $r = $customFilterValidator->validateCreation(['name' => 'test', 'user_id' => 1, 'project_id' => 1, 'is_shared' => 0]);
        $this->assertFalse($r[0]);
    }

    public function testValidateModification(): void
    {
        $validator = new CustomFilterValidator($this->container);

        $r = $validator->validateModification(['id' => 1, 'filter' => 'test', 'name' => 'test', 'user_id' => 1, 'project_id' => 1, 'is_shared' => 0]);
        $this->assertTrue($r[0]);

        $r = $validator->validateModification(['filter' => 'test', 'name' => 'test', 'user_id' => 1, 'project_id' => 1, 'is_shared' => 0]);
        $this->assertFalse($r[0]);

        $r = $validator->validateModification(['id' => 1, 'filter' => str_repeat('a', 65536), 'name' => 'test', 'user_id' => 1, 'project_id' => 1, 'is_shared' => 0]);
        $this->assertFalse($r[0]);

        $r = $validator->validateModification(['id' => 1, 'name' => 'test', 'user_id' => 1, 'project_id' => 1, 'is_shared' => 0]);
        $this->assertFalse($r[0]);
    }
}
