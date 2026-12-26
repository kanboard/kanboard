<?php

declare(strict_types=1);

namespace KanboardTests\units\Core\Http;

use KanboardTests\units\Base;
use Kanboard\Core\Http\OAuth2;
use Kanboard\Core\Http\Client;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class OAuth2Test extends Base
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->container['httpClient'] = $this
            ->getMockBuilder(Client::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['get', 'getJson', 'postJson', 'postJsonAsync', 'postForm', 'postFormAsync'])
            ->getMock();
    }

    public function testAuthUrl(): void
    {
        $oauth = new OAuth2($this->container);
        $oauth->createService('A', 'B', 'C', 'D', 'E', ['f', 'g']);
        $state = $oauth->getState();
        $this->assertEquals('D?response_type=code&client_id=A&redirect_uri=C&scope=f+g&state='.$state, $oauth->getAuthorizationUrl());
    }

    public function testAuthHeader(): void
    {
        $oauth = new OAuth2($this->container);
        $oauth->createService('A', 'B', 'C', 'D', 'E', ['f', 'g']);

        $oauth->setAccessToken('foobar', 'BeaRer');
        $this->assertEquals('Authorization: Bearer foobar', $oauth->getAuthorizationHeader());

        $oauth->setAccessToken('foobar', 'unknown');
        $this->assertEquals('', $oauth->getAuthorizationHeader());
    }

    public function testAccessToken(): void
    {
        $oauth = new OAuth2($this->container);

        $params = [
            'code' => 'something',
            'client_id' => 'A',
            'client_secret' => 'B',
            'redirect_uri' => 'C',
            'grant_type' => 'authorization_code',
            'state' => $oauth->getState(),
        ];

        $response = json_encode([
            'token_type' => 'bearer',
            'access_token' => 'plop',
        ]);

        $this->container['httpClient']
            ->expects($this->once())
            ->method('postForm')
            ->with('E', $params, ['Accept: application/json'])
            ->willReturn($response);

        $oauth->createService('A', 'B', 'C', 'D', 'E', ['f', 'g']);
        $oauth->getAccessToken('something');
    }
}
