<?php

namespace KanboardTests\units\Core\Session;

use KanboardTests\units\Base;
use Kanboard\Core\Http\Request;
use Kanboard\Core\Session\SessionManager;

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

    private function buildSessionManager(string $phpSelf): SessionManager
    {
        $this->container['request'] = new Request(
            $this->container,
            [
                'PHP_SELF' => $phpSelf,
                'REQUEST_METHOD' => 'GET',
            ]
        );

        return new SessionManager($this->container);
    }
}
