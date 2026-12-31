<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Ldap;

use KanboardTests\units\Base;
use Kanboard\Core\Ldap\Group;
use Kanboard\Core\Ldap\Entries;
use Kanboard\Core\Ldap\Client;
use Kanboard\Core\Ldap\Query;
use Kanboard\Group\LdapGroupProvider;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class LdapGroupTest extends Base
{
    private $query;
    private $client;
    private $group;

    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('ldap_connect') || ! function_exists('ldap_escape')) {
            $this->markTestSkipped('The PHP LDAP extension is required');
        }

        $this->client = $this
            ->getMockBuilder(Client::class)
            ->onlyMethods([
                'getConnection',
            ])
            ->getMock();

        $this->query = $this
            ->getMockBuilder(Query::class)
            ->setConstructorArgs([$this->client])
            ->onlyMethods([
                'execute',
                'hasResult',
                'getEntries',
            ])
            ->getMock();

        $this->group = $this
            ->getMockBuilder(Group::class)
            ->setConstructorArgs([$this->query])
            ->onlyMethods([
                'getAttributeName',
                'getBaseDn',
            ])
            ->getMock();
    }

    public function testGetGroups(): void
    {
        $entries = new Entries([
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
        ]);

        $this->client
            ->method('getConnection')
            ->willReturn('my_ldap_resource');

        $this->query
            ->expects($this->once())
            ->method('execute')
            ->with(
                $this->equalTo('CN=Users,DC=kanboard,DC=local'),
                $this->equalTo('(&(objectClass=group)(sAMAccountName=Kanboard*))')
            );

        $this->query
            ->expects($this->once())
            ->method('hasResult')
            ->willReturn(true);

        $this->query
            ->expects($this->once())
            ->method('getEntries')
            ->willReturn($entries);

        $this->group
            ->method('getAttributeName')
            ->willReturn('cn');

        $this->group
            ->method('getBaseDn')
            ->willReturn('CN=Users,DC=kanboard,DC=local');

        $groups = $this->group->find('(&(objectClass=group)(sAMAccountName=Kanboard*))');
        $this->assertCount(2, $groups);
        $this->assertInstanceOf(LdapGroupProvider::class, $groups[0]);
        $this->assertInstanceOf(LdapGroupProvider::class, $groups[1]);
        $this->assertEquals('Kanboard Other Group', $groups[0]->getName());
        $this->assertEquals('Kanboard Users', $groups[1]->getName());
        $this->assertEquals('CN=Kanboard Other Group,CN=Users,DC=kanboard,DC=local', $groups[0]->getExternalId());
        $this->assertEquals('CN=Kanboard Users,CN=Users,DC=kanboard,DC=local', $groups[1]->getExternalId());
    }

    public function testGetGroupsWithNoResult(): void
    {
        $entries = new Entries([]);

        $this->client
            ->method('getConnection')
            ->willReturn('my_ldap_resource');

        $this->query
            ->expects($this->once())
            ->method('execute')
            ->with(
                $this->equalTo('CN=Users,DC=kanboard,DC=local'),
                $this->equalTo('(&(objectClass=group)(sAMAccountName=Kanboard*))')
            );

        $this->query
            ->expects($this->once())
            ->method('hasResult')
            ->willReturn(false);

        $this->query
            ->expects($this->never())
            ->method('getEntries');

        $this->group
            ->method('getAttributeName')
            ->willReturn('cn');

        $this->group
            ->method('getBaseDn')
            ->willReturn('CN=Users,DC=kanboard,DC=local');

        $groups = $this->group->find('(&(objectClass=group)(sAMAccountName=Kanboard*))');
        $this->assertCount(0, $groups);
    }

    public function testGetBaseDnNotConfigured(): void
    {
        $this->expectException('\LogicException');

        $group = new Group($this->query);
        $group->getBaseDn();
    }
}
