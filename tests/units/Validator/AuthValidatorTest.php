<?php

declare(strict_types=1);

namespace KanboardTests\units\Validator;

use KanboardTests\units\Base;
use Kanboard\Validator\AuthValidator;

class AuthValidatorTest extends Base
{
    public function testValidateFormWithValidCaptchaRemovesCaptcha(): void
    {
        $this->container['userLockingModel']->incrementFailedLogin('admin');
        $this->container['userLockingModel']->incrementFailedLogin('admin');
        $this->container['userLockingModel']->incrementFailedLogin('admin');
        $_SESSION['captcha'] = 'test';

        $authValidator = new AuthValidator($this->container);
        list($valid, ) = $authValidator->validateForm([
            'username' => 'admin',
            'password' => 'admin',
            'captcha' => 'test',
        ]);

        $this->assertTrue($valid);
        $this->assertArrayNotHasKey('captcha', $_SESSION);
    }

    public function testValidateFormWithInvalidCaptchaRemovesCaptcha(): void
    {
        $this->container['userLockingModel']->incrementFailedLogin('admin');
        $this->container['userLockingModel']->incrementFailedLogin('admin');
        $this->container['userLockingModel']->incrementFailedLogin('admin');
        $_SESSION['captcha'] = 'test';

        $authValidator = new AuthValidator($this->container);
        list($valid, ) = $authValidator->validateForm([
            'username' => 'admin',
            'password' => 'admin',
            'captcha' => 'wrong',
        ]);

        $this->assertFalse($valid);
        $this->assertArrayNotHasKey('captcha', $_SESSION);
    }
}
