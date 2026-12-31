<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\TimezoneModel;

class TimezoneTest extends Base
{
    public function testGetTimezones(): void
    {
        $timezoneModel = new TimezoneModel($this->container);
        $this->assertNotEmpty($timezoneModel->getTimezones());
        $this->assertArrayHasKey('Europe/Paris', $timezoneModel->getTimezones());
        $this->assertContains('Europe/Paris', $timezoneModel->getTimezones());
        $this->assertArrayNotHasKey('', $timezoneModel->getTimezones());

        $this->assertArrayHasKey('', $timezoneModel->getTimezones(true));
        $this->assertContains('Application default', $timezoneModel->getTimezones(true));
    }

    public function testGetCurrentTimezone(): void
    {
        $timezoneModel = new TimezoneModel($this->container);
        $this->assertEquals('UTC', $timezoneModel->getCurrentTimezone());

        $_SESSION['user'] = ['timezone' => 'Europe/Paris'];
        $this->assertEquals('Europe/Paris', $timezoneModel->getCurrentTimezone());

        $_SESSION['user'] = ['timezone' => 'Something'];
        $this->assertEquals('Something', $timezoneModel->getCurrentTimezone());
    }
}
