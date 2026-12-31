<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\UserModel;
use Kanboard\Model\UserMetadataModel;

class UserMetadataTest extends Base
{
    public function testOperations(): void
    {
        $m = new UserMetadataModel($this->container);
        $u = new UserModel($this->container);

        $this->assertEquals(2, $u->create(['username' => 'foobar']));

        $this->assertTrue($m->save(1, ['key1' => 'value1']));
        $this->assertTrue($m->save(1, ['key1' => 'value2']));
        $this->assertTrue($m->save(2, ['key1' => 'value1']));
        $this->assertTrue($m->save(2, ['key2' => 'value2']));

        $this->assertEquals('value2', $m->get(1, 'key1'));
        $this->assertEquals('value1', $m->get(2, 'key1'));
        $this->assertEquals('', $m->get(2, 'key3'));
        $this->assertEquals('default', $m->get(2, 'key3', 'default'));

        $this->assertTrue($m->exists(2, 'key1'));
        $this->assertFalse($m->exists(2, 'key3'));

        $this->assertEquals(['key1' => 'value2'], $m->getAll(1));
        $this->assertEquals(['key1' => 'value1', 'key2' => 'value2'], $m->getAll(2));

        $this->assertTrue($m->remove(2, 'key1'));
        $this->assertFalse($m->remove(2, 'key1'));

        $this->assertEquals(['key2' => 'value2'], $m->getAll(2));
    }

    public function testSaveTaskSearchAllFieldsPreference(): void
    {
        $m = new UserMetadataModel($this->container);

        $this->assertEquals(0, $m->get(1, UserMetadataModel::KEY_TASK_SEARCH_ALL_FIELDS, 0));

        $this->assertTrue($m->save(1, [UserMetadataModel::KEY_TASK_SEARCH_ALL_FIELDS => '1']));
        $this->assertEquals(1, $m->get(1, UserMetadataModel::KEY_TASK_SEARCH_ALL_FIELDS, 0));

        $this->assertTrue($m->save(1, [UserMetadataModel::KEY_TASK_SEARCH_ALL_FIELDS => '0']));
        $this->assertEquals(0, $m->get(1, UserMetadataModel::KEY_TASK_SEARCH_ALL_FIELDS, 0));
    }
}
