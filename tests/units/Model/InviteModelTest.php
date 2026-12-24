<?php

declare(strict_types=1);

namespace KanboardTests\units\Model;

use KanboardTests\units\Base;
use Kanboard\Model\InviteModel;
use Kanboard\Core\Mail\Client;

#[\PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations]
class InviteModelTest extends Base
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->container['emailClient'] = $this
            ->getMockBuilder(Client::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['send'])
            ->getMock();
    }

    public function testCreation(): void
    {
        $inviteModel = new InviteModel($this->container);

        $this->container['emailClient']
            ->expects($this->exactly(2))
            ->method('send');

        $inviteModel->createInvites(['user@domain1.tld', '', 'user@domain2.tld'], 1);
    }

    public function testGetByToken(): void
    {
        $inviteModel = new InviteModel($this->container);
        $inviteModel->createInvites(['user@domain1.tld'], 1);

        $token = $this->container['db']->table(InviteModel::TABLE)->eq('email', 'user@domain1.tld')->findOneColumn('token');
        $invite = $inviteModel->getByToken($token);

        $this->assertNotEmpty($invite);
        $this->assertEquals('user@domain1.tld', $invite['email']);
        $this->assertEquals(1, $invite['project_id']);
        $this->assertEqualsWithDelta(time() + InviteModel::DURATION, $invite['date_expiration'], 5);
    }

    public function testGetByTokenWhenExpired(): void
    {
        $inviteModel = new InviteModel($this->container);
        $inviteModel->createInvites(['user@domain1.tld'], 1);

        $token = $this->container['db']->table(InviteModel::TABLE)->eq('email', 'user@domain1.tld')->findOneColumn('token');
        $this->assertTrue($this->container['db']->table(InviteModel::TABLE)->eq('token', $token)->update(['date_expiration' => strtotime('-1 day')]));

        $this->assertEmpty($inviteModel->getByToken($token));
    }

    public function testGetByTokenWithUnknownToken(): void
    {
        $inviteModel = new InviteModel($this->container);
        $inviteModel->createInvites(['user@domain1.tld'], 1);

        $this->assertEmpty($inviteModel->getByToken('foobar'));
    }

    public function testRemove(): void
    {
        $inviteModel = new InviteModel($this->container);
        $inviteModel->createInvites(['user@domain1.tld', 'user@domain2.tld'], 0);
        $this->assertTrue($inviteModel->remove('user@domain1.tld'));
        $this->assertFalse($inviteModel->remove('foobar'));
    }
}
