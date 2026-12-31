<?php

declare(strict_types=1);

namespace Kanboard\Core\Http;

use KanboardTests\units\Core\Http\RememberMeCookieTest;

function setcookie($name, $value = "", array $options = [])
{
    return RememberMeCookieTest::$functions->setcookie($name, $value, $options);
}

namespace KanboardTests\units\Core\Http;

use Kanboard\Core\Http\RememberMeCookie;
use Kanboard\Core\Http\Request;
use KanboardTests\units\Base;

class RememberMeFunctionsProxy
{
    public function setcookie($name, $value = "", array $options = [])
    {
    }
}

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class RememberMeCookieTest extends Base
{
    public static $functions;

    protected function setUp(): void
    {
        parent::setup();

        self::$functions = $this
            ->getMockBuilder(RememberMeFunctionsProxy::class)
            ->onlyMethods([
                'setcookie',
            ])
            ->getMock();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        self::$functions = null;
    }

    public function testEncode(): void
    {
        $cookie = new RememberMeCookie($this->container);
        $this->assertEquals('a|b', $cookie->encode('a', 'b'));
    }

    public function testDecode(): void
    {
        $cookie = new RememberMeCookie($this->container);
        $this->assertEquals(['token' => 'a', 'sequence' => 'b'], $cookie->decode('a|b'));
    }

    public function testHasCookie(): void
    {
        $this->container['request'] = new Request($this->container, [], [], [], [], []);

        $cookie = new RememberMeCookie($this->container);
        $this->assertFalse($cookie->hasCookie());

        $this->container['request'] = new Request($this->container, [], [], [], [], [RememberMeCookie::COOKIE_NAME => 'miam']);
        $this->assertTrue($cookie->hasCookie());
    }

    public function testWrite(): void
    {
        self::$functions
            ->expects($this->once())
            ->method('setcookie')
            ->with(
                RememberMeCookie::COOKIE_NAME,
                'myToken|mySequence',
                [
                    'expires' => 1234,
                    'path' => '',
                    'domain' => '',
                    'secure' => false,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]
            )
            ->willReturn(true);

        $cookie = new RememberMeCookie($this->container);
        $this->assertTrue($cookie->write('myToken', 'mySequence', 1234));
    }

    public function testRead(): void
    {
        $this->container['request'] = new Request($this->container, [], [], [], [], []);

        $cookie = new RememberMeCookie($this->container);
        $this->assertFalse($cookie->read());

        $this->container['request'] = new Request($this->container, [], [], [], [], [RememberMeCookie::COOKIE_NAME => 'T|S']);

        $this->assertEquals(['token' => 'T', 'sequence' => 'S'], $cookie->read());
    }

    public function testRemove(): void
    {
        self::$functions
            ->expects($this->once())
            ->method('setcookie')
            ->with(
                RememberMeCookie::COOKIE_NAME,
                '',
                [
                    'expires' => time() - 3600,
                    'path' => '',
                    'domain' => '',
                    'secure' => false,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]
            )
            ->willReturn(true);

        $cookie = new RememberMeCookie($this->container);
        $this->assertTrue($cookie->remove());
    }
}
