<?php

namespace Kanboard\ServiceProvider;

use Kanboard\Core\Mail\Client as EmailClient;
use Kanboard\Core\Mail\Transport\Mail;
use Kanboard\Core\Mail\Transport\Sendmail;
use Kanboard\Core\Mail\Transport\Smtp;
use Pimple\Container;
use Pimple\ServiceProviderInterface;

/**
 * Mail Provider
 *
 * @package Kanboard\ServiceProvider
 * @author  Frederic Guillot
 */
class MailProvider implements ServiceProviderInterface
{
    /**
     * Registers services on the given container.
     */
    public function register(Container $container)
    {
        $container['emailClient'] = function ($container): EmailClient {
            $mailer = new EmailClient($container);
            $mailer->setTransport('smtp', Smtp::class);
            $mailer->setTransport('sendmail', Sendmail::class);
            $mailer->setTransport('mail', Mail::class);
            return $mailer;
        };

        return $container;
    }
}
