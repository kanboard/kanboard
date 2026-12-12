<?php

namespace KanboardTests\units\Core;

use Kanboard\Notification\MailDigestNotification;
use KanboardTests\units\Base;

class NotificationSettingsTemplateTest extends Base
{
    public function testGroupedEmailHelpIsShownOnlyWhenOffered()
    {
        $values = array(
            'user' => array('id' => 1),
            'projects' => array(),
            'notifications' => array('notification_types' => array('email'), 'notifications_filter' => 4),
            'filters' => array(4 => 'All tasks'),
            'digest_delay' => 600,
        );

        $html = $this->container['template']->render('user_view/notifications', $values + array(
            'types' => array('email' => 'Email', 'web' => 'Web'),
        ));

        $this->assertStringNotContainsString('grouped per task', $html);

        $html = $this->container['template']->render('user_view/notifications', $values + array(
            'types' => array('email' => 'Email', 'web' => 'Web', MailDigestNotification::TYPE => 'Email (grouped per task)'),
        ));

        $this->assertStringContainsString('name="notification_types[email_digest]"', $html);
        $this->assertStringContainsString('at most 10 minute(s) after the first one', $html);

        $html = $this->container['template']->render('user_view/notifications', array('digest_delay' => 30) + $values + array(
            'types' => array(MailDigestNotification::TYPE => 'Email (grouped per task)'),
        ));

        $this->assertStringContainsString('at most 1 minute(s) after the first one', $html);
    }
}
