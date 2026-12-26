<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Http;

use KanboardTests\units\Base;
use Kanboard\Core\Http\Request;

class RequestTest extends Base
{
    public function testGetStringParam(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEquals('', $request->getStringParam('myvar'));

        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEquals('default', $request->getStringParam('myvar', 'default'));

        $request = new Request($this->container, [], ['myvar' => 'myvalue'], [], [], []);
        $this->assertEquals('myvalue', $request->getStringParam('myvar'));
    }

    public function testGetIntegerParam(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEquals(0, $request->getIntegerParam('myvar'));

        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEquals(5, $request->getIntegerParam('myvar', 5));

        $request = new Request($this->container, [], ['myvar' => 'myvalue'], [], [], []);
        $this->assertEquals(0, $request->getIntegerParam('myvar'));

        $request = new Request($this->container, [], ['myvar' => '123'], [], [], []);
        $this->assertEquals(123, $request->getIntegerParam('myvar'));
    }

    public function testGetValues(): void
    {
        $request = new Request($this->container, [], [], ['myvar' => 'myvalue'], [], []);
        $this->assertEmpty($request->getValue('myvar'));

        $request = new Request($this->container, [], [], ['myvar' => 'myvalue', 'csrf_token' => $this->container['token']->getCSRFToken()], [], []);
        $this->assertEquals('myvalue', $request->getValue('myvar'));

        $request = new Request($this->container, [], [], ['myvar' => 'myvalue', 'csrf_token' => $this->container['token']->getCSRFToken()], [], []);
        $this->assertEquals(['myvar' => 'myvalue'], $request->getValues());

        $request = new Request($this->container, [], [], ['myvar' => 'myvalue', '-----------------------------7e1c32510025c--' => '', 'csrf_token' => $this->container['token']->getCSRFToken()], [], []);
        $this->assertEquals(['myvar' => 'myvalue'], $request->getValues());
    }

    public function testGetFileContent(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEmpty($request->getFileContent('myfile'));

        $filename = tempnam(sys_get_temp_dir(), 'UnitTest');
        file_put_contents($filename, 'something');

        $request = new Request($this->container, [], [], [], ['myfile' => ['tmp_name' => $filename]], []);
        $this->assertEquals('something', $request->getFileContent('myfile'));

        unlink($filename);
    }

    public function testGetFilePath(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEmpty($request->getFilePath('myfile'));

        $request = new Request($this->container, [], [], [], ['myfile' => ['tmp_name' => 'somewhere']], []);
        $this->assertEquals('somewhere', $request->getFilePath('myfile'));
    }

    public function testIsPost(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertFalse($request->isPost());

        $request = new Request($this->container, ['REQUEST_METHOD' => 'POST'], [], [], [], []);
        $this->assertTrue($request->isPost());
    }

    public function testIsAjax(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertFalse($request->isAjax());

        $request = new Request($this->container, ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'], [], [], [], []);
        $this->assertTrue($request->isAjax());
    }

    public function testIsHTTPS(): void
    {
        $request = new Request($this->container, [], [], [], []);
        $this->assertFalse($request->isHTTPS());

        $request = new Request($this->container, ['HTTPS' => ''], [], [], [], []);
        $this->assertFalse($request->isHTTPS());

        $request = new Request($this->container, ['HTTPS' => 'off'], [], [], [], []);
        $this->assertFalse($request->isHTTPS());

        $request = new Request($this->container, ['HTTPS' => 'on'], [], [], [], []);
        $this->assertTrue($request->isHTTPS());

        $request = new Request($this->container, ['HTTPS' => '1'], [], [], [], []);
        $this->assertTrue($request->isHTTPS());

        $request = new Request($this->container, ['HTTP_X_FORWARDED_PROTO' => 'https'], [], [], [], []);
        $this->assertTrue($request->isHTTPS());

        $request = new Request($this->container, ['HTTP_X_FORWARDED_PROTO' => 'http'], [], [], [], []);
        $this->assertFalse($request->isHTTPS());
    }

    public function testGetCookie(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEmpty($request->getCookie('mycookie'));

        $request = new Request($this->container, [], [], [], [], ['mycookie' => 'miam']);
        $this->assertEquals('miam', $request->getCookie('mycookie'));
    }

    public function testGetHeader(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEmpty($request->getHeader('X-Forwarded-For'));

        $request = new Request($this->container, ['HTTP_X_FORWARDED_FOR' => 'test'], [], [], [], []);
        $this->assertEquals('test', $request->getHeader('X-Forwarded-For'));
    }

    public function testGetRemoteUserReturnsEmptyWhenHeaderMissing(): void
    {
        $server = ['REMOTE_ADDR' => '203.0.113.5'];
        $request = new Request($this->container, $server);
        $this->assertEmpty($request->getRemoteUser(['203.0.113.0/24']));
    }

    public function testGetRemoteUserReturnsHeaderValueWhenUsingTrustedProxy(): void
    {
        $server = [
            'REMOTE_ADDR' => '203.0.113.5',
            REVERSE_PROXY_USER_HEADER => 'test',
        ];
        $request = new Request($this->container, $server);
        $this->assertEquals('test', $request->getRemoteUser(['203.0.113.0/24']));
    }

    public function testGetRemoteUserReturnsEmptyWhenUsingUntrustedProxy(): void
    {
        $server = [
            'REMOTE_ADDR' => '198.51.100.5',
            REVERSE_PROXY_USER_HEADER => 'test',
        ];
        $request = new Request($this->container, $server);
        $this->assertEmpty($request->getRemoteUser(['203.0.113.0/24']));
    }

    public function testGetRemoteEmailReturnsEmptyWhenHeaderMissing(): void
    {
        $server = ['REMOTE_ADDR' => '203.0.113.5'];
        $request = new Request($this->container, $server);
        $this->assertEmpty($request->getRemoteEmail(['203.0.113.0/24']));
    }

    public function testGetRemoteEmailReturnsHeaderValueWhenUsingTrustedProxy(): void
    {
        $server = [
            'REMOTE_ADDR' => '203.0.113.5',
            REVERSE_PROXY_EMAIL_HEADER => 'test@example.com',
        ];
        $request = new Request($this->container, $server);
        $this->assertEquals('test@example.com', $request->getRemoteEmail(['203.0.113.0/24']));
    }

    public function testGetRemoteEmailReturnsEmptyWhenUsingUntrustedProxy(): void
    {
        $server = [
            'REMOTE_ADDR' => '198.51.100.5',
            REVERSE_PROXY_EMAIL_HEADER => 'test@example.com',
        ];
        $request = new Request($this->container, $server);
        $this->assertEmpty($request->getRemoteEmail(['203.0.113.0/24']));
    }

    public function testGetRemoteNameReturnsEmptyWhenHeaderMissing(): void
    {
        $server = ['REMOTE_ADDR' => '203.0.113.5'];
        $request = new Request($this->container, $server);
        $this->assertEmpty($request->getRemoteName(['203.0.113.0/24']));
    }

    public function testGetRemoteNameReturnsHeaderValueWhenUsingTrustedProxy(): void
    {
        $server = [
            'REMOTE_ADDR' => '203.0.113.5',
            REVERSE_PROXY_FULLNAME_HEADER => 'Test Name',
        ];
        $request = new Request($this->container, $server);
        $this->assertEquals('Test Name', $request->getRemoteName(['203.0.113.0/24']));
    }

    public function testGetRemoteNameReturnsEmptyWhenUsingUntrustedProxy(): void
    {
        $server = [
            'REMOTE_ADDR' => '198.51.100.5',
            REVERSE_PROXY_FULLNAME_HEADER => 'Test Name',
        ];
        $request = new Request($this->container, $server);
        $this->assertEmpty($request->getRemoteName(['203.0.113.0/24']));
    }

    public function testGetQueryString(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEmpty($request->getQueryString());

        $request = new Request($this->container, ['QUERY_STRING' => 'k=v'], [], [], [], []);
        $this->assertEquals('k=v', $request->getQueryString());
    }

    public function testGetUri(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEmpty($request->getUri());

        $request = new Request($this->container, ['REQUEST_URI' => '/blah'], [], [], [], []);
        $this->assertEquals('/blah', $request->getUri());
    }

    public function testGetUserAgent(): void
    {
        $request = new Request($this->container, [], [], [], [], []);
        $this->assertEquals('Unknown', $request->getUserAgent());

        $request = new Request($this->container, ['HTTP_USER_AGENT' => 'My browser'], [], [], [], []);
        $this->assertEquals('My browser', $request->getUserAgent());
    }

    public function testGetIpAddressReturnsEmptyStringWhenNoRemoteAddr(): void
    {
        $request = new Request($this->container);
        $this->assertEquals('', $request->getIpAddress());
    }

    public function testGetIpAddressReturnsRemoteAddrByDefault(): void
    {
        $request = new Request($this->container, ['REMOTE_ADDR' => '203.0.113.10']);
        $this->assertEquals('203.0.113.10', $request->getIpAddress());
    }

    public function testGetIpAddressUsesRightmostUntrustedForwardedAddress(): void
    {
        $server = [
            'REMOTE_ADDR' => '203.0.113.5',
            'HTTP_X_FORWARDED_FOR' => 'invalid, 198.51.100.42, 198.51.100.52',
        ];
        $request = new Request($this->container, $server);

        $this->assertEquals(
            '198.51.100.52',
            $request->getIpAddress(['HTTP_X_FORWARDED_FOR'], ['203.0.113.0/24'])
        );
    }

    public function testGetIpAddressIgnoresClientSuppliedLeftmostForwardedAddress(): void
    {
        $server = [
            'REMOTE_ADDR' => '172.17.0.1',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.77, 198.51.100.10',
        ];
        $request = new Request($this->container, $server);

        $this->assertEquals(
            '198.51.100.10',
            $request->getIpAddress(['HTTP_X_FORWARDED_FOR'], ['172.16.0.0/12'])
        );
    }

    public function testGetIpAddressSkipsTrustedProxyHopsInForwardedList(): void
    {
        $server = [
            'REMOTE_ADDR' => '10.0.0.2',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.77, 198.51.100.10, 10.0.0.1',
        ];
        $request = new Request($this->container, $server);

        $this->assertEquals(
            '198.51.100.10',
            $request->getIpAddress(['HTTP_X_FORWARDED_FOR'], ['10.0.0.0/8'])
        );
    }

    public function testGetIpAddressTrustsSingleValueProxyHeaderOverForwardedList(): void
    {
        $server = [
            'REMOTE_ADDR' => '10.0.0.2',
            'HTTP_X_REAL_IP' => '198.51.100.10',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.77, 198.51.100.99',
        ];
        $request = new Request($this->container, $server);

        $this->assertEquals(
            '198.51.100.10',
            $request->getIpAddress(['HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR'], ['10.0.0.0/8'])
        );
    }

    public function testGetIpAddressKeepsProxySetSingleValueWhenItMatchesTheProxy(): void
    {
        $server = [
            'REMOTE_ADDR' => '10.0.0.2',
            'HTTP_X_REAL_IP' => '10.0.0.2',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.77, 10.0.0.2',
        ];
        $request = new Request($this->container, $server);

        $this->assertEquals(
            '10.0.0.2',
            $request->getIpAddress(['HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR'], ['10.0.0.0/8'])
        );
    }

    public function testGetIpAddressFallsBackWhenForwardedListContainsOnlyTrustedHops(): void
    {
        $server = [
            'REMOTE_ADDR' => '10.0.0.2',
            'HTTP_X_FORWARDED_FOR' => '10.0.0.1, 10.0.0.3',
        ];
        $request = new Request($this->container, $server);

        $this->assertEquals(
            '10.0.0.2',
            $request->getIpAddress(['HTTP_X_FORWARDED_FOR'], ['10.0.0.0/8'])
        );
    }

    public function testGetIpAddressSkipsTrustedIpv6ProxyHop(): void
    {
        $server = [
            'REMOTE_ADDR' => '2001:db8:1::1',
            'HTTP_X_FORWARDED_FOR' => '2001:db8::9, 2001:db8::abcd, 2001:db8:1::2',
        ];
        $request = new Request($this->container, $server);

        $this->assertEquals(
            '2001:db8::abcd',
            $request->getIpAddress(['HTTP_X_FORWARDED_FOR'], ['2001:db8:1::/48'])
        );
    }

    public function testGetIpAddressFallsBackToRemoteAddrWhenHeaderInvalid(): void
    {
        $server = [
            'REMOTE_ADDR' => '203.0.113.5',
            'HTTP_X_FORWARDED_FOR' => 'still-invalid',
        ];
        $request = new Request($this->container, $server);

        $this->assertEquals(
            '203.0.113.5',
            $request->getIpAddress(['HTTP_X_FORWARDED_FOR'], ['203.0.113.0/24'])
        );
    }

    public function testGetIpAddressSupportsIPv6ForwardedValues(): void
    {
        $server = [
            'REMOTE_ADDR' => '2001:db8::10',
            'HTTP_X_FORWARDED_FOR' => '2001:db8::abcd',
        ];
        $request = new Request($this->container, $server);

        $this->assertEquals(
            '2001:db8::abcd',
            $request->getIpAddress(['HTTP_X_FORWARDED_FOR'], ['2001:db8::/32'])
        );
    }

    public function testGetIpAddressIgnoresUntrustedProxyHeaders(): void
    {
        $server = [
            'REMOTE_ADDR' => '198.51.100.1',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.77',
        ];
        $request = new Request($this->container, $server);

        $this->assertEquals(
            '198.51.100.1',
            $request->getIpAddress(['HTTP_X_FORWARDED_FOR'], ['203.0.113.0/24'])
        );
    }

    public function testIsTrustedProxyWithIPv4Networks(): void
    {
        $request = new Request($this->container, ['REMOTE_ADDR' => '203.0.113.5']);

        $this->assertTrue($request->isTrustedProxy(['203.0.113.0/24']));
        $this->assertFalse($request->isTrustedProxy(['198.51.100.0/24']));
    }

    public function testIsTrustedProxyWithIPv6Networks(): void
    {
        $request = new Request($this->container, ['REMOTE_ADDR' => '2001:db8::abcd']);

        $this->assertTrue($request->isTrustedProxy(['2001:db8::/32']));
        $this->assertFalse($request->isTrustedProxy(['2001:db9::/32']));
    }

    public function testIsTrustedProxyWithIPv4Loopback(): void
    {
        $request = new Request($this->container, ['REMOTE_ADDR' => '127.0.0.1']);

        $this->assertTrue($request->isTrustedProxy(['127.0.0.0/8']));
        $this->assertFalse($request->isTrustedProxy(['10.0.0.0/8']));
    }

    public function testIsTrustedProxyWithIPv6Loopback(): void
    {
        $request = new Request($this->container, ['REMOTE_ADDR' => '::1']);

        $this->assertTrue($request->isTrustedProxy(['::1/128']));
        $this->assertFalse($request->isTrustedProxy(['2001:db8::/128']));
    }

    public function testIsTrustedProxyIgnoresNetworksWithInvalidMask(): void
    {
        $request = new Request($this->container, ['REMOTE_ADDR' => '203.0.113.5']);

        $this->assertFalse($request->isTrustedProxy(['10.0.0.0/eight']));
        $this->assertFalse($request->isTrustedProxy(['10.0.0.0/-8']));
        $this->assertFalse($request->isTrustedProxy(['10.0.0.0/33']));
        $this->assertTrue($request->isTrustedProxy(['10.0.0.0/eight', '203.0.113.0/24']));
        $this->assertTrue($request->isTrustedProxy(['0.0.0.0/0']));

        $request = new Request($this->container, ['REMOTE_ADDR' => '2001:db8::abcd']);

        $this->assertFalse($request->isTrustedProxy(['2001:db9::/abc']));
        $this->assertFalse($request->isTrustedProxy(['2001:db9::/129']));
        $this->assertTrue($request->isTrustedProxy(['2001:db9::/abc', '2001:db8::/32']));
    }

    public function testIsSafeRedirectUriRejectsEmptyString(): void
    {
        $request = new Request($this->container);
        $this->assertFalse($request->isSafeRedirectUri('   '));
    }

    public function testIsSafeRedirectUriRejectsBackslashes(): void
    {
        $request = new Request($this->container);
        $this->assertFalse($request->isSafeRedirectUri('/admin\\panel'));
    }

    public function testIsSafeRedirectUriRejectsProtocolRelative(): void
    {
        $request = new Request($this->container);
        $this->assertFalse($request->isSafeRedirectUri('//example.com/dashboard'));
    }

    public function testIsSafeRedirectUriRejectsRelativePathsWithoutSlash(): void
    {
        $request = new Request($this->container);
        $this->assertFalse($request->isSafeRedirectUri('settings'));
    }

    public function testIsSafeRedirectUriRejectsAbsoluteUrls(): void
    {
        $request = new Request($this->container);
        $this->assertFalse($request->isSafeRedirectUri('https://example.org/login'));
    }

    public function testIsSafeRedirectUriAcceptsRelativePath(): void
    {
        $request = new Request($this->container);
        $this->assertTrue($request->isSafeRedirectUri('/board/1/tasks'));
    }

    public function testIsSafeRedirectUriAcceptsQueryString(): void
    {
        $request = new Request($this->container);
        $this->assertTrue($request->isSafeRedirectUri('/?redirect=1&foo=bar'));
    }
}
