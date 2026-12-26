<?php

declare(strict_types=1);

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Validator\UserValidator;
use Kanboard\Core\Security\Role;

class UserValidatorTest extends Base
{
    public function testValidateApiModificationUsername(): void
    {
        $userValidator = new UserValidator($this->container);

        $this->assertTrue($userValidator->validateApiModification(['id' => 1])[0]);
        $this->assertTrue($userValidator->validateApiModification(['id' => 1, 'username' => 'someone'])[0]);

        list($valid, $errors) = $userValidator->validateApiModification(['id' => 1, 'username' => '']);
        $this->assertFalse($valid);
        $this->assertArrayHasKey('username', $errors);
    }

    public function testValidatePasswordModification(): void
    {
        $userValidator = new UserValidator($this->container);

        $_SESSION['user'] = [
            'id' => 1,
            'role' => Role::APP_ADMIN,
            'username' => 'admin',
        ];

        $result = $userValidator->validatePasswordModification([]);
        $this->assertFalse($result[0]);

        $result = $userValidator->validatePasswordModification(['id' => 1]);
        $this->assertFalse($result[0]);

        $result = $userValidator->validatePasswordModification(['id' => 1, 'password' => '123456']);
        $this->assertFalse($result[0]);

        $result = $userValidator->validatePasswordModification(['id' => 1, 'password' => '123456', 'confirmation' => 'wrong']);
        $this->assertFalse($result[0]);

        $result = $userValidator->validatePasswordModification(['id' => 1, 'password' => '123456', 'confirmation' => '123456']);
        $this->assertFalse($result[0]);

        $result = $userValidator->validatePasswordModification(['id' => 1, 'password' => '123456', 'confirmation' => '123456', 'current_password' => 'wrong']);
        $this->assertFalse($result[0]);

        $result = $userValidator->validatePasswordModification(['id' => 1, 'password' => '123456', 'confirmation' => '123456', 'current_password' => 'admin']);
        $this->assertTrue($result[0]);
    }
}
