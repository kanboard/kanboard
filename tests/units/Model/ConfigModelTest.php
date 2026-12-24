<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\ConfigModel;

class ConfigModelTest extends Base
{
    public function testRegenerateToken(): void
    {
        $configModel = new ConfigModel($this->container);
        $token = $configModel->getOption('api_token');
        $this->assertTrue($configModel->regenerateToken('api_token'));
        $this->assertNotEquals($token, $configModel->getOption('api_token'));
    }

    public function testGenerateMissingTokens(): void
    {
        $configModel = new ConfigModel($this->container);
        $this->assertTrue($configModel->save(['api_token' => '']));
        $this->assertTrue($this->container['db']->table('settings')->eq('option', 'webhook_token')->remove());
        $this->assertSame('', $configModel->get('api_token'));
        $this->assertSame('', $configModel->get('webhook_token'));

        $configModel->generateMissingTokens();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{60}$/', $configModel->get('api_token'));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{60}$/', $configModel->get('webhook_token'));
        $this->assertSame($configModel->get('api_token'), $configModel->getOption('api_token'));
        $this->assertSame($configModel->get('webhook_token'), $configModel->getOption('webhook_token'));
    }

    public function testGenerateMissingTokensKeepsExistingTokens(): void
    {
        $configModel = new ConfigModel($this->container);
        $apiToken = $configModel->getOption('api_token');
        $webhookToken = $configModel->getOption('webhook_token');
        $this->assertNotEmpty($apiToken);
        $this->assertNotEmpty($webhookToken);

        $configModel->generateMissingTokens();

        $this->assertSame($apiToken, $configModel->getOption('api_token'));
        $this->assertSame($webhookToken, $configModel->getOption('webhook_token'));
    }

    public function testCRUDOperations(): void
    {
        $configModel = new ConfigModel($this->container);

        $this->assertTrue($configModel->save(['key1' => 'value1']));
        $this->assertTrue($configModel->save(['key1' => 'value2']));
        $this->assertTrue($configModel->save(['key2' => 'value2']));

        $this->assertEquals('value2', $configModel->getOption('key1'));
        $this->assertEquals('value2', $configModel->getOption('key2'));
        $this->assertEquals('', $configModel->getOption('key3'));
        $this->assertEquals('default', $configModel->getOption('key3', 'default'));

        $this->assertTrue($configModel->exists('key1'));
        $this->assertFalse($configModel->exists('key3'));

        $this->assertTrue($configModel->save(['key1' => 'value1']));

        $this->assertArrayHasKey('key1', $configModel->getAll());
        $this->assertArrayHasKey('key2', $configModel->getAll());

        $this->assertContains('value1', $configModel->getAll());
        $this->assertContains('value2', $configModel->getAll());
    }

    public function testSaveApplicationUrl(): void
    {
        $configModel = new ConfigModel($this->container);

        $this->assertTrue($configModel->save(['application_url' => 'http://localhost/']));
        $this->assertEquals('http://localhost/', $configModel->getOption('application_url'));

        $this->assertTrue($configModel->save(['application_url' => 'http://localhost']));
        $this->assertEquals('http://localhost/', $configModel->getOption('application_url'));

        $this->assertTrue($configModel->save(['application_url' => '']));
        $this->assertEquals('', $configModel->getOption('application_url'));
    }

    public function testDefaultValues(): void
    {
        $configModel = new ConfigModel($this->container);

        $this->assertEquals(172800, $configModel->getOption('board_highlight_period'));
        $this->assertEquals(60, $configModel->getOption('board_public_refresh_interval'));
        $this->assertEquals(10, $configModel->getOption('board_private_refresh_interval'));
        $this->assertEmpty($configModel->getOption('board_columns'));

        $this->assertEquals('yellow', $configModel->getOption('default_color'));
        $this->assertEquals('en_US', $configModel->getOption('application_language'));
        $this->assertEquals('UTC', $configModel->getOption('application_timezone'));
        $this->assertEquals('m/d/Y', $configModel->getOption('application_date_format'));
        $this->assertEmpty($configModel->getOption('application_url'));
        $this->assertEmpty($configModel->getOption('application_stylesheet'));
        $this->assertEquals('USD', $configModel->getOption('application_currency'));

        $this->assertEquals(0, $configModel->getOption('calendar_user_subtasks_time_tracking'));
        $this->assertEquals('date_started', $configModel->getOption('calendar_user_tasks'));
        $this->assertEquals('date_started', $configModel->getOption('calendar_user_tasks'));

        $this->assertEquals(0, $configModel->getOption('integration_gravatar'));
        $this->assertEquals(1, $configModel->getOption('cfd_include_closed_tasks'));
        $this->assertEquals(1, $configModel->getOption('password_reset'));

        $this->assertEquals(1, $configModel->getOption('subtask_time_tracking'));
        $this->assertEquals(0, $configModel->getOption('subtask_restriction'));
        $this->assertEmpty($configModel->getOption('project_categories'));

        $this->assertEmpty($configModel->getOption('webhook_url_task_modification'));
        $this->assertEmpty($configModel->getOption('webhook_url_task_creation'));
        $this->assertNotEmpty($configModel->getOption('webhook_token'));
        $this->assertEmpty($configModel->getOption('webhook_url'));

        $this->assertNotEmpty($configModel->getOption('api_token'));
    }

    public function testGetOption(): void
    {
        $configModel = new ConfigModel($this->container);

        $this->assertEquals('', $configModel->getOption('board_columns'));
        $this->assertEquals('test', $configModel->getOption('board_columns', 'test'));
        $this->assertEquals(0, $configModel->getOption('board_columns', 0));
    }

    public function testGetWithCaching(): void
    {
        $configModel = new ConfigModel($this->container);

        $this->assertEquals('UTC', $configModel->get('application_timezone'));
        $this->assertTrue($configModel->save(['application_timezone' => 'Europe/Paris']));

        $this->assertEquals('UTC', $configModel->get('application_timezone')); // cached value
        $this->assertEquals('Europe/Paris', $configModel->getOption('application_timezone'));

        $this->assertEquals('', $configModel->get('board_columns'));
        $this->assertEquals('test', $configModel->get('board_columns', 'test'));
        $this->assertEquals('test', $configModel->get('empty_value', 'test'));
    }

    public function testValueLength(): void
    {
        $configModel = new ConfigModel($this->container);
        $string = str_repeat('a', 65535);

        $this->assertTrue($configModel->save(['application_stylesheet' => $string]));
        $this->assertSame($string, $configModel->getOption('application_stylesheet'));
    }

    public function testUploadDatabaseRejectsFileThatIsNotSqlite(): void
    {
        $configModel = new ConfigModel($this->container);
        $file = tempnam(sys_get_temp_dir(), 'kb');

        foreach (['not a database', gzencode('not a database'), "\x1f\x8b corrupted gzip"] as $content) {
            file_put_contents($file, $content);
            $this->assertFalse($configModel->uploadDatabase($file));
        }

        unlink($file);

        // The current database connection is left untouched
        $this->assertTrue($configModel->save(['application_language' => 'fr_FR']));
        $this->assertSame('fr_FR', $configModel->getOption('application_language'));
    }
}
