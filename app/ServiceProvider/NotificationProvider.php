<?php

namespace Kanboard\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Kanboard\Model\UserNotificationTypeModel;
use Kanboard\Model\ProjectNotificationTypeModel;
use Kanboard\Notification\MailDigestNotification;
use Kanboard\Notification\MailNotification as MailNotification;
use Kanboard\Notification\WebNotification as WebNotification;

/**
 * Notification Provider
 *
 * @package Kanboard\ServiceProvider
 * @author  Frederic Guillot
 */
class NotificationProvider implements ServiceProviderInterface
{
    /**
     * Register providers
     *
     * @access public
     * @return \Pimple\Container
     */
    public function register(Container $container)
    {
        $container['userNotificationTypeModel'] = function ($container): UserNotificationTypeModel {
            $type = new UserNotificationTypeModel($container);
            $type->setType(MailNotification::TYPE, t('Email'), '\Kanboard\Notification\MailNotification');

            // Always registered, so that users who selected it keep receiving emails (sent at once) when it is turned off
            $type->setType(
                MailDigestNotification::TYPE,
                t('Email (grouped per task)'),
                '\Kanboard\Notification\MailDigestNotification',
                ! $container['notificationDigestModel']->isEnabled()
            );

            $type->setType(WebNotification::TYPE, t('Web'), '\Kanboard\Notification\WebNotification');

            if ($container['notificationDigestModel']->isRequested() && ! $container['notificationDigestModel']->hasValidSettings()) {
                $container['logger']->error('NotificationDigest: NOTIFICATION_DIGEST_QUIET_PERIOD must be an integer >= 0 and NOTIFICATION_DIGEST_MAX_DELAY an integer >= NOTIFICATION_DIGEST_QUIET_PERIOD, grouped emails are disabled');
            }

            return $type;
        };

        $container['projectNotificationTypeModel'] = function ($container): ProjectNotificationTypeModel {
            $type = new ProjectNotificationTypeModel($container);
            $type->setType('webhook', 'Webhook', '\Kanboard\Notification\WebhookNotification', true);
            $type->setType('activity_stream', 'ActivityStream', '\Kanboard\Notification\ActivityStreamNotification', true);
            return $type;
        };

        return $container;
    }
}
