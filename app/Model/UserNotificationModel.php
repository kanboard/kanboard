<?php

namespace Kanboard\Model;

use Kanboard\Core\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Core\Translator;
use Kanboard\Notification\MailDigestNotification;
use Kanboard\Notification\MailNotification;

/**
 * User Notification
 *
 * @package  Kanboard\Model
 * @author   Frederic Guillot
 */
class UserNotificationModel extends Base
{
    /**
     * Send notifications to people
     *
     * @access public
     * @param  string $event_name
     */
    public function sendNotifications($event_name, array $event_data)
    {
        $users = $this->getUsersWithNotificationEnabled($event_data['task']['project_id'], $this->userSession->getId());

        foreach ($users as $user) {
            if ($this->userNotificationFilterModel->shouldReceiveNotification($user, $event_data)) {
                $this->sendUserNotification($user, $event_name, $event_data);
            }
        }
    }

    /**
     * Send notification to someone
     *
     * @access public
     * @param  array     $user        User
     * @param  string    $event_name
     */
    public function sendUserNotification(array $user, $event_name, array $event_data)
    {
        if (isset($event_data['comment']) && ! $this->canSeeComment($user, $event_data['comment'])) {
            return;
        }

        $loadedLocales = Translator::$locales;
        Translator::unload();

        // Use the user language otherwise use the application language (do not use the session language)
        if (! empty($user['language'])) {
            Translator::load($user['language']);
        } else {
            Translator::load($this->configModel->get('application_language', 'en_US'));
        }

        foreach ($this->getNotificationTypes($user['id']) as $type) {
            $this->userNotificationTypeModel->getType($type)->notifyUser($user, $event_name, $event_data);
        }

        // Restore locales
        Translator::$locales = $loadedLocales;
    }

    /**
     * Get the notification types selected by a user
     *
     * When both "Email" and "Email (grouped per task)" are selected, only the grouped one is used,
     * so that the user does not receive every email twice.
     *
     * @access private
     * @param  integer $user_id
     * @return string[]
     */
    private function getNotificationTypes($user_id)
    {
        $types = $this->userNotificationTypeModel->getSelectedTypes($user_id);

        if (in_array(MailDigestNotification::TYPE, $types, true)) {
            $types = array_values(array_diff($types, array(MailNotification::TYPE)));
        }

        return $types;
    }

    /**
     * Get the notification types to select in the settings form
     *
     * When "Email (grouped per task)" is selected but not offered (turned off), its emails are sent
     * at once: the form shows "Email" instead, and saving the form keeps the user on "Email".
     *
     * @access private
     * @param  integer $user_id
     * @return string[]
     */
    private function getDisplayedNotificationTypes($user_id)
    {
        $types = $this->userNotificationTypeModel->getSelectedTypes($user_id);
        $offeredTypes = $this->userNotificationTypeModel->getTypes();

        if (in_array(MailDigestNotification::TYPE, $types, true) && ! isset($offeredTypes[MailDigestNotification::TYPE])) {
            $types = array_diff($types, array(MailDigestNotification::TYPE));
            $types[] = MailNotification::TYPE;
        }

        return array_values(array_unique($types));
    }

    /**
     * Return true if the application role of the user allows to see the comment
     *
     * @access public
     * @return bool
     */
    public function canSeeComment(array $user, array $comment)
    {
        $visibility = isset($comment['visibility']) ? $comment['visibility'] : Role::APP_USER;
        $role = isset($user['role']) ? $user['role'] : '';

        switch ($visibility) {
            case Role::APP_USER:
                return true;
            case Role::APP_MANAGER:
                return $role === Role::APP_MANAGER || $role === Role::APP_ADMIN;
            default:
                return $role === Role::APP_ADMIN;
        }
    }

    /**
     * Get a list of people with notifications enabled
     *
     * @access public
     * @param  integer   $project_id        Project id
     * @param  integer   $exclude_user_id   User id to exclude
     * @return array
     */
    public function getUsersWithNotificationEnabled($project_id, $exclude_user_id = 0)
    {
        $users = array();
        $members = $this->getProjectUserMembersWithNotificationEnabled($project_id, $exclude_user_id);
        $groups = $this->getProjectGroupMembersWithNotificationEnabled($project_id, $exclude_user_id);

        foreach (array_merge($members, $groups) as $user) {
            if (! isset($users[$user['id']])) {
                $users[$user['id']] = $user;
            }
        }

        return array_values($users);
    }

    /**
     * Enable notification for someone
     *
     * @access public
     * @param  integer $user_id
     * @return boolean
     */
    public function enableNotification($user_id)
    {
        return $this->db->table(UserModel::TABLE)->eq('id', $user_id)->update(array('notifications_enabled' => 1));
    }

    /**
     * Disable notification for someone
     *
     * @access public
     * @param  integer $user_id
     * @return boolean
     */
    public function disableNotification($user_id)
    {
        return $this->db->table(UserModel::TABLE)->eq('id', $user_id)->update(array('notifications_enabled' => 0));
    }

    /**
     * Save settings for the given user
     *
     * @access public
     * @param  integer   $user_id   User id
     * @param  array     $values    Form values
     */
    public function saveSettings($user_id, array $values)
    {
        $types = empty($values['notification_types']) ? array() : array_keys($values['notification_types']);

        if (! empty($types)) {
            $this->enableNotification($user_id);
        } else {
            $this->disableNotification($user_id);
        }

        $filter = empty($values['notifications_filter']) ? UserNotificationFilterModel::FILTER_BOTH : $values['notifications_filter'];
        $project_ids = empty($values['notification_projects']) ? array() : array_keys($values['notification_projects']);

        $this->userNotificationFilterModel->saveFilter($user_id, $filter);
        $this->userNotificationFilterModel->saveSelectedProjects($user_id, $project_ids);
        $this->userNotificationTypeModel->saveSelectedTypes($user_id, $types);
    }

    /**
     * Read user settings to display the form
     *
     * @access public
     * @param  integer   $user_id   User id
     * @return array
     */
    public function readSettings($user_id)
    {
        $values = $this->db->table(UserModel::TABLE)->eq('id', $user_id)->columns('notifications_enabled', 'notifications_filter')->findOne();
        $values['notification_types'] = $this->getDisplayedNotificationTypes($user_id);
        $values['notification_projects'] = $this->userNotificationFilterModel->getSelectedProjects($user_id);
        return $values;
    }

    /**
     * Get a list of group members with notification enabled
     *
     * @access private
     * @param  integer   $project_id        Project id
     * @param  integer   $exclude_user_id   User id to exclude
     * @return array
     */
    private function getProjectUserMembersWithNotificationEnabled($project_id, $exclude_user_id)
    {
        return $this->db
            ->table(ProjectUserRoleModel::TABLE)
            ->columns(UserModel::TABLE.'.id', UserModel::TABLE.'.username', UserModel::TABLE.'.name', UserModel::TABLE.'.email', UserModel::TABLE.'.language', UserModel::TABLE.'.notifications_filter', UserModel::TABLE.'.role')
            ->join(UserModel::TABLE, 'id', 'user_id')
            ->eq(ProjectUserRoleModel::TABLE.'.project_id', $project_id)
            ->eq(UserModel::TABLE.'.notifications_enabled', '1')
            ->eq(UserModel::TABLE.'.is_active', 1)
            ->neq(UserModel::TABLE.'.id', $exclude_user_id)
            ->findAll();
    }

    private function getProjectGroupMembersWithNotificationEnabled($project_id, $exclude_user_id)
    {
        return $this->db
            ->table(ProjectGroupRoleModel::TABLE)
            ->columns(UserModel::TABLE.'.id', UserModel::TABLE.'.username', UserModel::TABLE.'.name', UserModel::TABLE.'.email', UserModel::TABLE.'.language', UserModel::TABLE.'.notifications_filter', UserModel::TABLE.'.role')
            ->join(GroupMemberModel::TABLE, 'group_id', 'group_id', ProjectGroupRoleModel::TABLE)
            ->join(UserModel::TABLE, 'id', 'user_id', GroupMemberModel::TABLE)
            ->eq(ProjectGroupRoleModel::TABLE.'.project_id', $project_id)
            ->eq(UserModel::TABLE.'.notifications_enabled', '1')
            ->neq(UserModel::TABLE.'.id', $exclude_user_id)
            ->eq(UserModel::TABLE.'.is_active', 1)
            ->findAll();
    }
}
