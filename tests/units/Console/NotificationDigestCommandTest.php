<?php

namespace KanboardTests\units\Console;

use Kanboard\Console\NotificationDigestCommand;
use Kanboard\Model\NotificationDigestModel;
use KanboardTests\units\Base;
use Symfony\Component\Console\Tester\CommandTester;

class NotificationDigestCommandTest extends Base
{
    public function testSendDueAndAll(): void
    {
        $model = $this->getMockBuilder(NotificationDigestModel::class)
            ->setConstructorArgs([$this->container])
            ->onlyMethods(['sendDueDigests', 'getPendingCounts'])
            ->getMock();

        $calls = [];

        $model->expects($this->exactly(2))
            ->method('sendDueDigests')
            ->willReturnCallback(function ($now, $all = false) use (&$calls): int {
                $calls[] = [$now, $all];
                return $all ? 3 : 1;
            });

        $model->method('getPendingCounts')->willReturn(['notifications' => 4, 'emails' => 2]);
        $this->container['notificationDigestModel'] = $model;

        $tester = new CommandTester(new NotificationDigestCommand($this->container));

        $this->assertSame(0, $tester->execute([]));
        $this->assertSame("1 email(s) sent, 4 notification(s) waiting for 2 email(s)\n", $tester->getDisplay());

        $this->assertSame(0, $tester->execute(['--all' => true]));
        $this->assertSame("3 email(s) sent, 4 notification(s) waiting for 2 email(s)\n", $tester->getDisplay());

        $this->assertFalse($calls[0][1]);
        $this->assertTrue($calls[1][1]);
        $this->assertEqualsWithDelta(time(), $calls[0][0], 5);
    }

    public function testInvalidSettings(): void
    {
        $this->container['notificationDigestModel']->configure(true, 600, 120);
        $tester = new CommandTester(new NotificationDigestCommand($this->container));

        $this->assertSame(1, $tester->execute([]));
        $this->assertStringContainsString('NOTIFICATION_DIGEST_MAX_DELAY an integer >= NOTIFICATION_DIGEST_QUIET_PERIOD', $tester->getDisplay());

        // Waiting notifications can still be sent
        $this->assertSame(0, $tester->execute(['--all' => true]));
        $this->assertSame("0 email(s) sent, 0 notification(s) waiting for 0 email(s)\n", $tester->getDisplay());
    }
}
