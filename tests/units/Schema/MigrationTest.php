<?php

declare(strict_types=1);

namespace KanboardTests\units\Schema;

use Kanboard\Model\ConfigModel;
use KanboardTests\units\Base;

class MigrationTest extends Base
{
    public function testRotateLeakedTokens(): void
    {
        $leakedToken = '0fde96ab43568a586f9e4ab95e6a38e7a955dcc6124a073f023e951a4197';
        $configModel = new ConfigModel($this->container);
        $this->assertTrue($configModel->save(['api_token' => $leakedToken]));
        $webhookToken = $configModel->getOption('webhook_token');

        \Schema\rotate_leaked_tokens($this->container['db']->getConnection());

        $apiToken = $configModel->getOption('api_token');
        $this->assertNotEquals($leakedToken, $apiToken);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{60}$/', $apiToken);
        $this->assertSame($webhookToken, $configModel->getOption('webhook_token'));
    }
}
