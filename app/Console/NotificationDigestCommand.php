<?php

namespace Kanboard\Console;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Send the grouped email notifications that are due
 *
 * Meant to run from cron every minute when NOTIFICATION_DIGEST is enabled.
 *
 * @package  Kanboard\Console
 */
class NotificationDigestCommand extends BaseCommand
{
    protected function configure()
    {
        $this
            ->setName('notification:digests')
            ->setDescription('Send the grouped email notifications that are due')
            ->addOption('all', null, InputOption::VALUE_NONE, 'Send all waiting notifications now, due or not');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $all = (bool) $input->getOption('all');

        if (! $all && ! $this->notificationDigestModel->hasValidSettings()) {
            $output->writeln('<error>NOTIFICATION_DIGEST_QUIET_PERIOD must be an integer >= 0 and NOTIFICATION_DIGEST_MAX_DELAY an integer >= NOTIFICATION_DIGEST_QUIET_PERIOD; use --all to send all waiting notifications</error>');
            return 1;
        }

        $sent = $this->notificationDigestModel->sendDueDigests(time(), $all);
        $pending = $this->notificationDigestModel->getPendingCounts();

        $output->writeln(sprintf(
            '%d email(s) sent, %d notification(s) waiting for %d email(s)',
            $sent,
            $pending['notifications'],
            $pending['emails']
        ));

        return 0;
    }
}
