<?php

namespace Kanboard\Notification;

use Kanboard\Core\Base;
use Kanboard\Core\Notification\NotificationInterface;
use Throwable;

/**
 * Grouped Email Notification ("Email (grouped per task)")
 *
 * Task notifications are stored and sent later as one email per user and task,
 * see NotificationDigestModel. Other notifications are sent at once, as the
 * "Email" notification method does.
 *
 * @package  Kanboard\Notification
 */
class MailDigestNotification extends Base implements NotificationInterface
{
    /**
     * Notification type
     *
     * @var string
     */
    const TYPE = 'email_digest';

    /**
     * Send notification to a user
     *
     * @access public
     * @param  string    $event_name
     */
    public function notifyUser(array $user, $event_name, array $event_data)
    {
        if (empty($user['email'])) {
            return;
        }

        if (! $this->notificationDigestModel->isEnabled() || ! $this->notificationDigestModel->isCollectable($event_name, $event_data)) {
            $this->sendNow($user, $event_name, $event_data);
            return;
        }

        try {
            $this->notificationDigestModel->collect($user, $event_name, $event_data);
        } catch (Throwable $e) {
            // Never lose a notification: send it at once instead
            $this->logger->error('NotificationDigest: unable to store the "'.$event_name.'" notification for user #'.$user['id'].', sending it at once: '.$e->getMessage());
            $this->sendNow($user, $event_name, $event_data);
        }
    }

    /**
     * Send notification to a project
     *
     * @access public
     * @param  string    $event_name
     */
    public function notifyProject(array $project, $event_name, array $event_data)
    {
    }

    /**
     * Send the notification at once, as the "Email" notification method does
     *
     * @access private
     * @param  string    $event_name
     */
    private function sendNow(array $user, $event_name, array $event_data): void
    {
        $mailNotification = new MailNotification($this->container);
        $mailNotification->notifyUser($user, $event_name, $event_data);
    }
}
