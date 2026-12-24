<?php

declare(strict_types=1);

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Validator\PasswordResetValidator;

class PasswordResetValidatorTest extends Base
{
    public function testValidateModification(): void
    {
        $passwordResetValidator = new PasswordResetValidator($this->container);
        list($valid, ) = $passwordResetValidator->validateModification(['password' => 'test123', 'confirmation' => 'test123']);
        $this->assertTrue($valid);
    }

    public function testValidateModificationWithWrongPasswords(): void
    {
        $passwordResetValidator = new PasswordResetValidator($this->container);
        list($valid, ) = $passwordResetValidator->validateModification(['password' => 'test123', 'confirmation' => 'test456']);
        $this->assertFalse($valid);
    }

    public function testValidateModificationWithPasswordTooShort(): void
    {
        $passwordResetValidator = new PasswordResetValidator($this->container);
        list($valid, ) = $passwordResetValidator->validateModification(['password' => 'test', 'confirmation' => 'test']);
        $this->assertFalse($valid);
    }

    public function testValidateCreation(): void
    {
        $_SESSION['captcha'] = 'test';

        $passwordResetValidator = new PasswordResetValidator($this->container);
        list($valid, ) = $passwordResetValidator->validateCreation(['username' => 'foobar', 'captcha' => 'test']);
        $this->assertTrue($valid);
    }

    public function testValidateCreationWithNoUsername(): void
    {
        $_SESSION['captcha'] = 'test';

        $passwordResetValidator = new PasswordResetValidator($this->container);
        list($valid, ) = $passwordResetValidator->validateCreation(['captcha' => 'test']);
        $this->assertFalse($valid);
    }

    public function testValidateCreationWithWrongCaptcha(): void
    {
        $_SESSION['captcha'] = 'test123';

        $passwordResetValidator = new PasswordResetValidator($this->container);
        list($valid, ) = $passwordResetValidator->validateCreation(['username' => 'foobar', 'captcha' => 'test']);
        $this->assertFalse($valid);
    }

    public function testValidateCreationWithMissingCaptcha(): void
    {
        $passwordResetValidator = new PasswordResetValidator($this->container);
        list($valid, ) = $passwordResetValidator->validateCreation(['username' => 'foobar', 'captcha' => 'test']);
        $this->assertFalse($valid);
    }
}
