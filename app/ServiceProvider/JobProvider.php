<?php

namespace Kanboard\ServiceProvider;

use Kanboard\Job\CommentEventJob;
use Kanboard\Job\NotificationJob;
use Kanboard\Job\ProjectFileEventJob;
use Kanboard\Job\ProjectMetricJob;
use Kanboard\Job\SubtaskEventJob;
use Kanboard\Job\TaskEventJob;
use Kanboard\Job\TaskFileEventJob;
use Kanboard\Job\TaskLinkEventJob;
use Kanboard\Job\UserMentionJob;
use Pimple\Container;
use Pimple\ServiceProviderInterface;

/**
 * Class JobProvider
 *
 * @package Kanboard\ServiceProvider
 * @author  Frederic Guillot
 */
class JobProvider implements ServiceProviderInterface
{
    /**
     * Register providers
     *
     * @access public
     * @return \Pimple\Container
     */
    public function register(Container $container)
    {
        $container['commentEventJob'] = $container->factory(function ($c): CommentEventJob {
            return new CommentEventJob($c);
        });

        $container['subtaskEventJob'] = $container->factory(function ($c): SubtaskEventJob {
            return new SubtaskEventJob($c);
        });

        $container['taskEventJob'] = $container->factory(function ($c): TaskEventJob {
            return new TaskEventJob($c);
        });

        $container['taskFileEventJob'] = $container->factory(function ($c): TaskFileEventJob {
            return new TaskFileEventJob($c);
        });

        $container['taskLinkEventJob'] = $container->factory(function ($c): TaskLinkEventJob {
            return new TaskLinkEventJob($c);
        });

        $container['projectFileEventJob'] = $container->factory(function ($c): ProjectFileEventJob {
            return new ProjectFileEventJob($c);
        });

        $container['notificationJob'] = $container->factory(function ($c): NotificationJob {
            return new NotificationJob($c);
        });

        $container['projectMetricJob'] = $container->factory(function ($c): ProjectMetricJob {
            return new ProjectMetricJob($c);
        });

        $container['userMentionJob'] = $container->factory(function ($c): UserMentionJob {
            return new UserMentionJob($c);
        });

        return $container;
    }
}
