<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Session;

use KanboardTests\units\Base;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Session\SessionManager;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\TestWith;
use SessionHandlerInterface;

class SessionManagerTest extends Base
{
    public function testCookiePathAtRoot(): void
    {
        $this->assertEquals('/', $this->buildSessionManager('/index.php')->getCookiePath());
    }

    public function testCookiePathInSubDirectoryHasNoTrailingSlash(): void
    {
        $this->assertEquals('/kanboard', $this->buildSessionManager('/kanboard/index.php')->getCookiePath());
    }

    public function testCookiePathInNestedSubDirectoryHasNoTrailingSlash(): void
    {
        $this->assertEquals('/apps/kanboard', $this->buildSessionManager('/apps/kanboard/index.php')->getCookiePath());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    #[TestWith(['db', 'php', 'php_serialize'])]
    #[TestWith(['php', 'php', 'php'])]
    #[TestWith(['php', 'php_binary', 'php_binary'])]
    #[TestWith(['php', 'php_serialize', 'php_serialize'])]
    #[TestWith(['php', 'PHP_SERIALIZE', 'PHP_SERIALIZE'])]
    public function testSessionSerializer(string $handler, string $configured, string $expected): void
    {
        $directory = $this->setUpSessionStore($handler, $configured);

        try {
            $this->buildSessionManager('/index.php')->open();
            $this->assertSame('user', session_module_name());
            $this->assertSame($expected, ini_get('session.serialize_handler'));

            $_SESSION['redirectAfterLogin'] = '/dashboard';
            $this->assertTrue(session_write_close());
            $_SESSION = [];
            $this->assertTrue(session_start());
            $this->assertSame('/dashboard', $_SESSION['redirectAfterLogin']);
        } finally {
            $this->tearDownSessionStore($directory);
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testLegacySerializedSessionIsDiscarded(): void
    {
        $directory = $this->setUpSessionStore('php', 'php');
        $sessionID = bin2hex(random_bytes(16));
        $data = serialize(['redirectAfterLogin' => '/?x=|'.serialize(new UnserializeProbe())]);
        file_put_contents($directory.'/sess_'.$sessionID, $data);

        try {
            session_id($sessionID);
            $this->buildSessionManager('/index.php')->open();

            $this->assertFalse(UnserializeProbe::$unserialized);
            $this->assertNotSame($sessionID, session_id());
            $this->assertSame([], $_SESSION);
            $this->assertSame($data, file_get_contents($directory.'/sess_'.$sessionID));
        } finally {
            $this->tearDownSessionStore($directory);
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testUnknownSessionIdIsRegenerated(): void
    {
        $directory = $this->setUpSessionStore('php', 'php');
        $sessionID = bin2hex(random_bytes(16));

        try {
            session_id($sessionID);
            $this->buildSessionManager('/index.php')->open();

            $this->assertNotSame($sessionID, session_id());
            $this->assertFileDoesNotExist($directory.'/sess_'.$sessionID);
        } finally {
            $this->tearDownSessionStore($directory);
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testMalformedSessionIdIsRegenerated(): void
    {
        $directory = $this->setUpSessionStore('php', 'php');
        $warnings = [];
        set_error_handler(function (int $errno, string $message) use (&$warnings): bool {
            $warnings[] = $message;
            return true;
        });

        try {
            session_id('abc.def');
            $this->buildSessionManager('/index.php')->open();

            $this->assertSame(PHP_SESSION_ACTIVE, session_status());
            $this->assertNotSame('abc.def', session_id());
            $this->assertSame([], $warnings);
        } finally {
            restore_error_handler();
            $this->tearDownSessionStore($directory);
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testRegisteredSessionHandlerIsKept(): void
    {
        $directory = $this->setUpSessionStore('php', 'php');
        $handler = new class() implements SessionHandlerInterface {
            public array $sessions = [];

            public function open(string $path, string $name): bool
            {
                return true;
            }

            public function close(): bool
            {
                return true;
            }

            public function read(string $id): string|false
            {
                return $this->sessions[$id] ?? '';
            }

            public function write(string $id, string $data): bool
            {
                $this->sessions[$id] = $data;
                return true;
            }

            public function destroy(string $id): bool
            {
                unset($this->sessions[$id]);
                return true;
            }

            public function gc(int $max_lifetime): int|false
            {
                return 0;
            }
        };
        session_set_save_handler($handler, true);

        try {
            $this->buildSessionManager('/index.php')->open();
            $_SESSION['redirectAfterLogin'] = '/dashboard';
            $sessionID = session_id();
            $this->assertTrue(session_write_close());

            $this->assertSame('redirectAfterLogin|s:10:"/dashboard";', $handler->sessions[$sessionID]);
        } finally {
            $this->tearDownSessionStore($directory);
        }
    }

    private function setUpSessionStore(string $handler, string $serializer): string
    {
        define('Kanboard\Core\Session\SESSION_HANDLER', $handler);
        $directory = sys_get_temp_dir().'/kanboard-session-'.bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        ini_set('session.save_handler', 'files');
        session_save_path($directory);
        ini_set('session.serialize_handler', $serializer);

        return $directory;
    }

    private function tearDownSessionStore(string $directory): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        array_map('unlink', glob($directory.'/*'));
        rmdir($directory);
    }

    private function buildSessionManager(string $scriptName): SessionManager
    {
        $this->container['request'] = new Request(
            $this->container,
            [
                'SCRIPT_NAME' => $scriptName,
                'REQUEST_METHOD' => 'GET',
            ]
        );

        return new SessionManager($this->container);
    }
}
