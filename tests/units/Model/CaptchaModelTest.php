<?php

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\CaptchaModel;

class CaptchaModelTest extends Base
{
    public function testLockAfterFailedLogins()
    {
        $captchaModel = new CaptchaModel($this->container);

        for ($i = 1; $i < BRUTEFORCE_CAPTCHA; $i++) {
            $captchaModel->incrementFailedLogin('192.0.2.1');
        }

        $this->assertFalse($captchaModel->isLocked('192.0.2.1'));

        $captchaModel->incrementFailedLogin('192.0.2.1');
        $this->assertTrue($captchaModel->isLocked('192.0.2.1'));
        $this->assertFalse($captchaModel->isLocked('192.0.2.2'));
    }

    public function testLockLastsLockdownDuration()
    {
        $captchaModel = new CaptchaModel($this->container);

        for ($i = 0; $i < BRUTEFORCE_CAPTCHA; $i++) {
            $captchaModel->incrementFailedLogin('192.0.2.1');
        }

        $data = $this->getCaptchaData();
        $this->assertGreaterThanOrEqual(time() + BRUTEFORCE_LOCKDOWN_DURATION * 60 - 5, $data['192.0.2.1']['lock_expiration_date']);
    }

    public function testResetFailedLogin()
    {
        $captchaModel = new CaptchaModel($this->container);

        for ($i = 0; $i < BRUTEFORCE_CAPTCHA; $i++) {
            $captchaModel->incrementFailedLogin('192.0.2.1');
        }

        $this->assertTrue($captchaModel->isLocked('192.0.2.1'));

        $captchaModel->resetFailedLogin('192.0.2.1');
        $this->assertFalse($captchaModel->isLocked('192.0.2.1'));
    }

    private function getCaptchaData(): array
    {
        return json_decode($this->container['configModel']->getOption('captcha_data', '{}'), true);
    }
}
