<?php

namespace KanboardTests\units\Core;

use Kanboard\Notification\MailDigestNotification;
use KanboardTests\units\Base;

class NotificationSettingsTemplateTest extends Base
{
    public function testGroupedEmailHelpIsShownOnlyWhenOffered(): void
    {
        $values = [
            'user' => ['id' => 1],
            'projects' => [],
            'notifications' => ['notification_types' => ['email'], 'notifications_filter' => 4],
            'filters' => [4 => 'All tasks'],
            'digest_delay' => 600,
        ];

        $html = $this->container['template']->render('user_view/notifications', $values + [
            'types' => ['email' => 'Email', 'web' => 'Web'],
        ]);

        $this->assertStringNotContainsString('grouped per task', $html);

        $html = $this->container['template']->render('user_view/notifications', $values + [
            'types' => ['email' => 'Email', 'web' => 'Web', MailDigestNotification::TYPE => 'Email (grouped per task)'],
        ]);

        $this->assertStringContainsString('name="notification_types[email_digest]"', $html);
        $this->assertStringContainsString('at most 10 minute(s) after the first one', $html);

        $html = $this->container['template']->render('user_view/notifications', ['digest_delay' => 30] + $values + [
            'types' => [MailDigestNotification::TYPE => 'Email (grouped per task)'],
        ]);

        $this->assertStringContainsString('at most 1 minute(s) after the first one', $html);
    }
}
