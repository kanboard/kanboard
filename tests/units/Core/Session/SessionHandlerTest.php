<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Session;

use KanboardTests\units\Base;
use Kanboard\Core\Session\SessionHandler;

class SessionHandlerTest extends Base
{
    public function testWriteCreatesSession(): void
    {
        $handler = new SessionHandler($this->container['db']);
        $data = serialize(['SomeKey' => 'SomeValue']);

        $this->assertSame('', $handler->read('SomeSessionId'));
        $this->assertTrue($handler->write('SomeSessionId', $data));
        $this->assertSame($data, $handler->read('SomeSessionId'));
        $this->assertEquals(1, $this->container['db']->table(SessionHandler::TABLE)->count());
    }

    public function testWriteUpdatesSession(): void
    {
        $handler = new SessionHandler($this->container['db']);
        $this->assertTrue($handler->write('SecondSessionId', serialize(['SomeKey' => 'SomeValue'])));

        $this->container['db']->table(SessionHandler::TABLE)->eq('id', 'SecondSessionId')->update(['expire_at' => 1]);

        $data = serialize(['SomeKey' => 'SomeUpdatedValue']);
        $this->assertTrue($handler->write('SecondSessionId', $data));
        $this->assertSame($data, $handler->read('SecondSessionId'));

        $expireAt = $this->container['db']->table(SessionHandler::TABLE)->eq('id', 'SecondSessionId')->findOneColumn('expire_at');
        $this->assertGreaterThan(time(), (int) $expireAt);
        $this->assertEquals(1, $this->container['db']->table(SessionHandler::TABLE)->count());
    }

    public function testWriteLeavesOtherSessionsAlone(): void
    {
        $handler = new SessionHandler($this->container['db']);
        $first = serialize(['testkey' => '1']);
        $second = serialize(['testkey' => '2']);

        $this->assertTrue($handler->write('s1', $first));
        $this->assertTrue($handler->write('s2', $second));

        $this->assertSame($first, $handler->read('s1'));
        $this->assertSame($second, $handler->read('s2'));
    }

    public function testCreateSidReturnsRandomIds(): void
    {
        $handler = new SessionHandler($this->container['db']);
        $first = $handler->create_sid();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $first);
        $this->assertNotSame($first, $handler->create_sid());
    }

    public function testValidateId(): void
    {
        $handler = new SessionHandler($this->container['db']);
        $this->assertFalse($handler->validateId('UnknownSessionId'));

        $this->assertTrue($handler->write('ValidSessionId', serialize(['SomeKey' => 'SomeValue'])));
        $this->assertTrue($handler->validateId('ValidSessionId'));

        $this->container['db']->table(SessionHandler::TABLE)->eq('id', 'ValidSessionId')->update(['expire_at' => 1]);
        $this->assertFalse($handler->validateId('ValidSessionId'));
    }

    public function testUpdateTimestampExtendsSession(): void
    {
        $handler = new SessionHandler($this->container['db']);
        $data = serialize(['SomeKey' => 'SomeValue']);
        $this->assertTrue($handler->write('TimestampSessionId', $data));

        $this->container['db']->table(SessionHandler::TABLE)->eq('id', 'TimestampSessionId')->update(['expire_at' => 1]);

        $this->assertTrue($handler->updateTimestamp('TimestampSessionId', $data));
        $this->assertSame($data, $handler->read('TimestampSessionId'));

        $expireAt = $this->container['db']->table(SessionHandler::TABLE)->eq('id', 'TimestampSessionId')->findOneColumn('expire_at');
        $this->assertGreaterThan(time(), (int) $expireAt);
    }

    public function testDataIsStoredAsJson(): void
    {
        $handler = new SessionHandler($this->container['db']);
        $data = serialize([
            'user' => ['id' => 1, 'username' => 'é😀', 'timezone' => null, 'is_ldap_user' => false],
            'postAuthenticationValidated' => true,
            'listOrder:3' => ['tasks.id', 'DESC'],
            'flash' => [],
            'float' => 1.0,
            'numeric' => '1',
        ]);

        $this->assertTrue($handler->write('JsonSessionId', $data));
        $this->assertJson($this->container['db']->table(SessionHandler::TABLE)->eq('id', 'JsonSessionId')->findOneColumn('data'));
        $this->assertSame($data, $handler->read('JsonSessionId'));
    }

    public function testSerializedSessionIsDiscarded(): void
    {
        $handler = new SessionHandler($this->container['db']);
        $this->container['db']->table(SessionHandler::TABLE)->insert([
            'id'        => 'SerializedSessionId',
            'expire_at' => time() + 3600,
            'data'      => serialize(['user' => ['id' => 1], 'probe' => new UnserializeProbe()]),
        ]);

        $this->assertSame('', $handler->read('SerializedSessionId'));
        $this->assertFalse($handler->validateId('SerializedSessionId'));
    }

    public function testInvalidUtf8KeepsSession(): void
    {
        $handler = new SessionHandler($this->container['db']);

        $this->assertTrue($handler->write('Utf8SessionId', serialize(['filters:1' => "caf\xe9", 'user' => ['id' => 1]])));
        $this->assertSame(
            ['filters:1' => "caf\u{FFFD}", 'user' => ['id' => 1]],
            unserialize($handler->read('Utf8SessionId'))
        );
    }
}
