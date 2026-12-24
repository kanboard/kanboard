<?php

declare(strict_types=1);

namespace KanboardTests\units\Job;

use KanboardTests\units\Base;
use Kanboard\Job\HttpAsyncJob;
use Kanboard\Core\Http\Client;

class HttpAsyncJobTest extends Base
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->container['httpClient'] = $this
            ->getMockBuilder(Client::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['doRequest', 'withPrivateNetworksBlocked'])
            ->getMock();

        $this->container['blockedHttpClient'] = $this
            ->getMockBuilder(Client::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['doRequest'])
            ->getMock();

        $this->container['httpClient']
            ->method('withPrivateNetworksBlocked')
            ->willReturn($this->container['blockedHttpClient']);
    }

    public function testJobParams(): void
    {
        $this->container['httpClient']
            ->expects($this->never())
            ->method('doRequest');

        $this->container['blockedHttpClient']
            ->expects($this->never())
            ->method('doRequest');

        $job = new HttpAsyncJob($this->container);
        $job->withParams('POST', 'https://example.org/', '{}', ['X-Test: 1'], true, true);

        $this->assertSame(['POST', 'https://example.org/', '{}', ['X-Test: 1'], true, true], $job->getJobParams());
    }

    public function testExecuteWithPrivateNetworksBlocked(): void
    {
        $this->container['httpClient']
            ->expects($this->never())
            ->method('doRequest');

        $this->container['blockedHttpClient']
            ->expects($this->once())
            ->method('doRequest')
            ->with('POST', 'https://example.org/', '{}', ['X-Test: 1'], false);

        $job = new HttpAsyncJob($this->container);
        $job->execute('POST', 'https://example.org/', '{}', ['X-Test: 1'], false, true);
    }

    public function testExecuteWithoutBlockingFlag(): void
    {
        $this->container['httpClient']
            ->expects($this->once())
            ->method('doRequest')
            ->with('POST', 'https://example.org/', '{}', ['X-Test: 1'], false);

        $this->container['blockedHttpClient']
            ->expects($this->never())
            ->method('doRequest');

        $job = new HttpAsyncJob($this->container);
        $job->execute('POST', 'https://example.org/', '{}', ['X-Test: 1']);
    }
}
