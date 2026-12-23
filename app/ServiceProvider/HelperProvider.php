<?php

namespace Kanboard\ServiceProvider;

use Kanboard\Core\Helper;
use Kanboard\Core\Template;
use Kanboard\Helper\AppHelper;
use Kanboard\Helper\AssetHelper;
use Kanboard\Helper\AvatarHelper;
use Kanboard\Helper\BoardHelper;
use Kanboard\Helper\CommentHelper;
use Kanboard\Helper\DateHelper;
use Kanboard\Helper\FileHelper;
use Kanboard\Helper\FormHelper;
use Kanboard\Helper\HookHelper;
use Kanboard\Helper\LayoutHelper;
use Kanboard\Helper\MailHelper;
use Kanboard\Helper\ModalHelper;
use Kanboard\Helper\ModelHelper;
use Kanboard\Helper\ProjectActivityHelper;
use Kanboard\Helper\ProjectHeaderHelper;
use Kanboard\Helper\ProjectRoleHelper;
use Kanboard\Helper\SubtaskHelper;
use Kanboard\Helper\TaskHelper;
use Kanboard\Helper\TextHelper;
use Kanboard\Helper\UrlHelper;
use Kanboard\Helper\UserHelper;
use Pimple\Container;
use Pimple\ServiceProviderInterface;

/**
 * Class HelperProvider
 *
 * @package Kanboard\ServiceProvider
 * @author  Frederic Guillot
 */
class HelperProvider implements ServiceProviderInterface
{
    public function register(Container $container)
    {
        $container['helper'] = new Helper($container);
        $container['helper']->register('app', AppHelper::class);
        $container['helper']->register('asset', AssetHelper::class);
        $container['helper']->register('board', BoardHelper::class);
        $container['helper']->register('comment', CommentHelper::class);
        $container['helper']->register('dt', DateHelper::class);
        $container['helper']->register('file', FileHelper::class);
        $container['helper']->register('form', FormHelper::class);
        $container['helper']->register('hook', HookHelper::class);
        $container['helper']->register('layout', LayoutHelper::class);
        $container['helper']->register('model', ModelHelper::class);
        $container['helper']->register('subtask', SubtaskHelper::class);
        $container['helper']->register('task', TaskHelper::class);
        $container['helper']->register('text', TextHelper::class);
        $container['helper']->register('url', UrlHelper::class);
        $container['helper']->register('user', UserHelper::class);
        $container['helper']->register('avatar', AvatarHelper::class);
        $container['helper']->register('projectRole', ProjectRoleHelper::class);
        $container['helper']->register('projectHeader', ProjectHeaderHelper::class);
        $container['helper']->register('projectActivity', ProjectActivityHelper::class);
        $container['helper']->register('mail', MailHelper::class);
        $container['helper']->register('modal', ModalHelper::class);

        $container['template'] = new Template($container['helper']);

        return $container;
    }
}
