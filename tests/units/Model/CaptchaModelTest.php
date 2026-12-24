<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\CaptchaModel;

class CaptchaModelTest extends Base
{
    public function testLockAfterFailedLogins(): void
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

    public function testLockLastsLockdownDuration(): void
    {
        $captchaModel = new CaptchaModel($this->container);

        for ($i = 0; $i < BRUTEFORCE_CAPTCHA; $i++) {
            $captchaModel->incrementFailedLogin('192.0.2.1');
        }

        $data = $this->getCaptchaData();
        $this->assertGreaterThanOrEqual(time() + BRUTEFORCE_LOCKDOWN_DURATION * 60 - 5, $data['192.0.2.1']['lock_expiration_date']);
    }

    public function testResetFailedLogin(): void
    {
        $captchaModel = new CaptchaModel($this->container);

        for ($i = 0; $i < BRUTEFORCE_CAPTCHA; $i++) {
            $captchaModel->incrementFailedLogin('192.0.2.1');
        }

        $this->assertTrue($captchaModel->isLocked('192.0.2.1'));

        $captchaModel->resetFailedLogin('192.0.2.1');
        $this->assertFalse($captchaModel->isLocked('192.0.2.1'));
    }

    public function testExpiredEntriesAreRemoved(): void
    {
        $this->setCaptchaData([
            '192.0.2.10' => ['failed_login' => 5, 'expiration_date' => time() - 1, 'lock_expiration_date' => time() - 1],
            '192.0.2.11' => ['failed_login' => 2, 'expiration_date' => 0],
        ]);

        $captchaModel = new CaptchaModel($this->container);
        $captchaModel->incrementFailedLogin('192.0.2.1');

        $this->assertSame(['192.0.2.1'], array_keys($this->getCaptchaData()));
    }

    public function testExpiredFailuresAreNotCounted(): void
    {
        $this->setCaptchaData([
            '192.0.2.1' => ['failed_login' => BRUTEFORCE_CAPTCHA, 'expiration_date' => time() - 1, 'lock_expiration_date' => time() - 1],
        ]);

        $captchaModel = new CaptchaModel($this->container);
        $captchaModel->incrementFailedLogin('192.0.2.1');

        $this->assertFalse($captchaModel->isLocked('192.0.2.1'));
        $this->assertSame(1, $this->getCaptchaData()['192.0.2.1']['failed_login']);
    }

    public function testNumberOfEntriesIsCapped(): void
    {
        $data = [];
        for ($i = 0; $i < 500; $i++) {
            $data['10.0.'.intdiv($i, 256).'.'.($i % 256)] = ['failed_login' => 1, 'expiration_date' => time() + 60 + $i];
        }

        $this->setCaptchaData($data);

        $captchaModel = new CaptchaModel($this->container);
        $captchaModel->incrementFailedLogin('192.0.2.1');

        $data = $this->getCaptchaData();
        $this->assertCount(500, $data);
        $this->assertArrayHasKey('192.0.2.1', $data);
        $this->assertArrayHasKey('10.0.1.243', $data);
        $this->assertArrayNotHasKey('10.0.0.0', $data);
    }

    public function testIpv6AddressesAreGroupedBySlash64(): void
    {
        $captchaModel = new CaptchaModel($this->container);

        for ($i = 1; $i <= BRUTEFORCE_CAPTCHA; $i++) {
            $captchaModel->incrementFailedLogin('2001:db8::'.$i);
        }

        $this->assertTrue($captchaModel->isLocked('2001:db8::ffff'));
        $this->assertFalse($captchaModel->isLocked('2001:db8:0:1::1'));
        $this->assertSame(['2001:db8::/64'], array_keys($this->getCaptchaData()));
    }

    public function testIpv4MappedAddressesAreNotGrouped(): void
    {
        $captchaModel = new CaptchaModel($this->container);

        for ($i = 0; $i < BRUTEFORCE_CAPTCHA; $i++) {
            $captchaModel->incrementFailedLogin('::ffff:192.0.2.1');
        }

        $this->assertTrue($captchaModel->isLocked('::ffff:192.0.2.1'));
        $this->assertFalse($captchaModel->isLocked('::ffff:192.0.2.2'));
    }

    private function getCaptchaData(): array
    {
        return json_decode($this->container['configModel']->getOption('captcha_data', '{}'), true);
    }

    private function setCaptchaData(array $data): void
    {
        $this->container['configModel']->save(['captcha_data' => json_encode($data)]);
    }
}
