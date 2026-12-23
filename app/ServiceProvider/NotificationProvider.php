<?php

namespace Kanboard\ServiceProvider;

use Pimple\Container;
use Pimple\ServiceProviderInterface;
use Kanboard\Model\UserNotificationTypeModel;
use Kanboard\Model\ProjectNotificationTypeModel;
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
            $type->setType(WebNotification::TYPE, t('Web'), WebNotification::class);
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
