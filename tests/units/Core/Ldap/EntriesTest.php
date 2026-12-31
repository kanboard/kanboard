<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Ldap;

use KanboardTests\units\Base;
use Kanboard\Core\Ldap\Entries;
use Kanboard\Core\Ldap\Entry;

class EntriesTest extends Base
{
    private array $entries = [
        'count' => 2,
        0 => [
            'cn' => [
                'count' => 1,
                0 => 'Kanboard Other Group',
            ],
            0 => 'cn',
            'count' => 1,
            'dn' => 'CN=Kanboard Other Group,CN=Users,DC=kanboard,DC=local',
        ],
        1 => [
            'cn' => [
                'count' => 1,
                0 => 'Kanboard Users',
            ],
            0 => 'cn',
            'count' => 1,
            'dn' => 'CN=Kanboard Users,CN=Users,DC=kanboard,DC=local',
        ],
    ];

    public function testGetAll(): void
    {
        $entries = new Entries([]);
        $this->assertEmpty($entries->getAll());

        $entries = new Entries($this->entries);
        $result = $entries->getAll();
        $this->assertCount(2, $result);
        $this->assertInstanceOf(Entry::class, $result[0]);
        $this->assertEquals('CN=Kanboard Users,CN=Users,DC=kanboard,DC=local', $result[1]->getDn());
        $this->assertEquals('Kanboard Users', $result[1]->getFirstValue('cn'));
    }

    public function testGetFirst(): void
    {
        $entries = new Entries([]);
        $this->assertEquals('', $entries->getFirstEntry()->getDn());

        $entries = new Entries($this->entries);
        $result = $entries->getFirstEntry();
        $this->assertInstanceOf(Entry::class, $result);
        $this->assertEquals('CN=Kanboard Other Group,CN=Users,DC=kanboard,DC=local', $result->getDn());
        $this->assertEquals('Kanboard Other Group', $result->getFirstValue('cn'));
    }
}
