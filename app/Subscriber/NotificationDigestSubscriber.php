<?php

namespace Kanboard\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Throwable;

/**
 * Send the grouped email notifications that are due at the end of web and API requests
 *
 * @package Kanboard\Subscriber
 */
class NotificationDigestSubscriber extends BaseSubscriber implements EventSubscriberInterface
{
    /**
     * True once the shutdown function is registered
     *
     * @access private
     * @var boolean
     */
    private $registered = false;

    public static function getSubscribedEvents()
    {
        return array(
            'app.bootstrap' => 'execute',
        );
    }

    public function execute()
    {
        if (! $this->registered && PHP_SAPI !== 'cli' && NOTIFICATION_DIGEST_SEND_ON_REQUEST && $this->notificationDigestModel->isEnabled()) {
            $this->registered = true;
            register_shutdown_function(array($this, 'sendDueDigests'));
        }
    }

    /**
     * Shutdown function: send the grouped emails that are due once the response is sent
     *
     * @access public
     */
    public function sendDueDigests()
    {
        try {
            $now = time();

            if (! $this->notificationDigestModel->hasDueDigests($now)) {
                return;
            }

            // Send the response first, so that the user does not wait for the mail server (PHP-FPM only)
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }

            // Release the session, so that the next request of the same user does not wait either
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            ignore_user_abort(true);
            $this->notificationDigestModel->sendDueDigests($now);
        } catch (Throwable $e) {
            $this->logger->error('NotificationDigest: unable to send the grouped emails that are due: '.$e->getMessage());
        }
    }
}
