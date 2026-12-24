<?php

declare(strict_types=1);

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Validator\GroupValidator;

class GroupValidatorTest extends Base
{
    public function testValidateCreation(): void
    {
        $groupValidator = new GroupValidator($this->container);

        $result = $groupValidator->validateCreation(['name' => 'Test']);
        $this->assertTrue($result[0]);

        $result = $groupValidator->validateCreation(['name' => '']);
        $this->assertFalse($result[0]);
    }

    public function testValidateModification(): void
    {
        $validator = new GroupValidator($this->container);

        $result = $validator->validateModification(['name' => 'Test', 'id' => 1]);
        $this->assertTrue($result[0]);

        $result = $validator->validateModification(['name' => 'Test']);
        $this->assertFalse($result[0]);
    }
}
