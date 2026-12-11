<?php

namespace KanboardTests\units\ServiceProvider;

use Kanboard\Notification\MailDigestNotification;
use Kanboard\Notification\MailNotification;
use Kanboard\Notification\WebNotification;
use Kanboard\ServiceProvider\NotificationProvider;
use KanboardTests\units\Base;
use KanboardTests\units\RecordingLogger;

class NotificationProviderTest extends Base
{
    public function testGroupedEmailIsHiddenWhenDisabled()
    {
        $this->assertFalse(NOTIFICATION_DIGEST);

        $types = $this->getUserNotificationTypeModel();

        $this->assertSame(array(MailNotification::TYPE, WebNotification::TYPE), array_keys($types->getTypes()));

        // Still registered: users who selected it keep receiving their emails, sent at once
        $this->assertSame(array(MailDigestNotification::TYPE), array_values($types->filterTypes(array(MailDigestNotification::TYPE))));
        $this->assertInstanceOf(MailDigestNotification::class, $types->getType(MailDigestNotification::TYPE));
    }

    public function testGroupedEmailIsOfferedWhenEnabled()
    {
        $this->container['notificationDigestModel']->configure(true, 120, 600);
        $types = $this->getUserNotificationTypeModel();

        $this->assertSame(
            array(MailNotification::TYPE => 'Email', MailDigestNotification::TYPE => 'Email (grouped per task)', WebNotification::TYPE => 'Web'),
            $types->getTypes()
        );
    }

    public function testInvalidSettingsAreLogged()
    {
        $logger = new RecordingLogger();

        $this->container['logger'] = $logger;
        $this->container['notificationDigestModel']->configure(true, 600, 120);
        $types = $this->getUserNotificationTypeModel();

        $this->assertArrayNotHasKey(MailDigestNotification::TYPE, $types->getTypes());

        $this->assertCount(1, $logger->errors);
        $this->assertStringContainsString('grouped emails are disabled', $logger->errors[0]);

        // Not logged when grouped emails are not turned on
        $logger->errors = array();
        $this->container['notificationDigestModel']->configure(false, 600, 120);
        $this->getUserNotificationTypeModel();
        $this->assertEmpty($logger->errors);
    }

    private function getUserNotificationTypeModel()
    {
        unset($this->container['userNotificationTypeModel']);
        $provider = new NotificationProvider();
        $provider->register($this->container);

        return $this->container['userNotificationTypeModel'];
    }
}
