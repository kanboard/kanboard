<?php

namespace Kanboard\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Kanboard\Model\UserNotificationTypeModel;
use Kanboard\Model\ProjectNotificationTypeModel;
use Kanboard\Notification\MailDigestNotification;
use Kanboard\Notification\MailNotification as MailNotification;
use Kanboard\Notification\WebNotification as WebNotification;
use Kanboard\Notification\ActivityStreamNotification;
use Kanboard\Notification\WebhookNotification;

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
            $type->setType(MailNotification::TYPE, t('Email'), MailNotification::class);

            // Always registered, so that users who selected it keep receiving emails (sent at once) when it is turned off
            $type->setType(
                MailDigestNotification::TYPE,
                t('Email (grouped per task)'),
                MailDigestNotification::class,
                ! $container['notificationDigestModel']->isEnabled()
            );

            $type->setType(WebNotification::TYPE, t('Web'), WebNotification::class);

            if ($container['notificationDigestModel']->isRequested() && ! $container['notificationDigestModel']->hasValidSettings()) {
                $container['logger']->error('NotificationDigest: NOTIFICATION_DIGEST_QUIET_PERIOD must be an integer >= 0 and NOTIFICATION_DIGEST_MAX_DELAY an integer >= NOTIFICATION_DIGEST_QUIET_PERIOD, grouped emails are disabled');
            }

            return $type;
        };

        $container['projectNotificationTypeModel'] = function ($container): ProjectNotificationTypeModel {
            $type = new ProjectNotificationTypeModel($container);
            $type->setType('webhook', 'Webhook', WebhookNotification::class, true);
            $type->setType('activity_stream', 'ActivityStream', ActivityStreamNotification::class, true);
            return $type;
        };

        return $container;
    }
}
