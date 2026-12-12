<?php

namespace KanboardTests\units\Subscriber;

use Kanboard\Model\NotificationDigestModel;
use Kanboard\Subscriber\NotificationDigestSubscriber;
use KanboardTests\units\Base;
use KanboardTests\units\RecordingLogger;
use RuntimeException;

class NotificationDigestSubscriberTest extends Base
{
    public function testSubscribedEvents()
    {
        $this->assertSame(array('app.bootstrap' => 'execute'), NotificationDigestSubscriber::getSubscribedEvents());
    }

    public function testNothingIsDue()
    {
        $model = $this->mockModel();
        $model->expects($this->once())->method('hasDueDigests')->willReturn(false);
        $model->expects($this->never())->method('sendDueDigests');

        $subscriber = new NotificationDigestSubscriber($this->container);
        $subscriber->sendDueDigests();
    }

    public function testDueEmailsAreSent()
    {
        $model = $this->mockModel();
        $model->expects($this->once())->method('hasDueDigests')->willReturn(true);
        $model->expects($this->once())->method('sendDueDigests')->willReturn(2);

        $subscriber = new NotificationDigestSubscriber($this->container);
        $subscriber->sendDueDigests();
    }

    public function testErrorsAreLogged()
    {
        $logger = new RecordingLogger();

        $this->container['logger'] = $logger;

        $model = $this->mockModel();
        $model->expects($this->once())->method('hasDueDigests')->willThrowException(new RuntimeException('Database unavailable'));

        $subscriber = new NotificationDigestSubscriber($this->container);
        $subscriber->sendDueDigests();

        $this->assertSame(array('NotificationDigest: unable to send the grouped emails that are due: Database unavailable'), $logger->errors);
    }

    public function testNotRegisteredFromTheCommandLine()
    {
        $model = $this->mockModel();
        $model->expects($this->never())->method('isEnabled');

        $subscriber = new NotificationDigestSubscriber($this->container);
        $subscriber->execute();
    }

    private function mockModel()
    {
        $model = $this->getMockBuilder(NotificationDigestModel::class)
            ->setConstructorArgs(array($this->container))
            ->onlyMethods(array('hasDueDigests', 'sendDueDigests', 'isEnabled'))
            ->getMock();

        $this->container['notificationDigestModel'] = $model;
        return $model;
    }
}
