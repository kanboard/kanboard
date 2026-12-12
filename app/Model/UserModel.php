<?php

namespace Kanboard\Model;

use PicoDb\Database;
use Kanboard\Core\Base;
use Kanboard\Core\Security\Token;
use Kanboard\Core\Security\Role;
use InvalidArgumentException;

/**
 * User model
 *
 * @package  Kanboard\Model
 * @author   Frederic Guillot
 */
class UserModel extends Base
{
    /**
     * SQL table name
     *
     * @var string
     */
    const TABLE = 'users';

    /**
     * Id used for everybody (filtering)
     *
     * @var integer
     */
    const EVERYBODY_ID = -1;

    /**
     * Columns that must never be exposed outside of the application
     *
     * @var string[]
     */
    const PRIVATE_COLUMNS = array('password', 'twofactor_secret', 'api_access_token', 'token');

    /**
     * Remove sensitive columns from a user row
     *
     * @access public
     * @return array
     */
    public function removePrivateColumns(array $user)
    {
        foreach (self::PRIVATE_COLUMNS as $column) {
            unset($user[$column]);
        }

        return $user;
    }

    /**
     * Check that the session belongs to an active user whose credentials did not change
     *
     * The fingerprint is compared strictly: a session without one (created before this
     * check existed) never matches and is therefore rejected.
     *
     * @access public
     * @param  integer  $userID
     * @param  string   $sessionRole
     * @param  string   $credentialsFingerprint
     * @return boolean
     */
    public function isValidSession($userID, $sessionRole, $credentialsFingerprint = '')
    {
        $user = $this->db->table(self::TABLE)
            ->columns('password', 'twofactor_secret')
            ->eq('id', $userID)
            ->eq('is_active', 1)
            ->eq('role', $sessionRole)
            ->findOne();

        if (empty($user)) {
            return false;
        }

        // Sessions opened before the last credentials change are no longer valid
        return $credentialsFingerprint === $this->getCredentialsFingerprint($user);
    }

    /**
     * Get a fingerprint of the user credentials: the password and the two factor secret
     *
     * @access public
     * @return string
     */
    public function getCredentialsFingerprint(array $user)
    {
        return hash('sha256', ($user['password'] ?? '') . ($user['twofactor_secret'] ?? ''));
    }

    public function has2FA($username)
    {
        return $this->db->table(self::TABLE)
            ->eq('username', $username)
            ->eq('is_active', 1)
            ->eq('twofactor_activated', 1)
            ->exists();
    }

    /**
     * Return true if the user exists
     *
     * @access public
     * @param  integer    $user_id   User id
     * @return boolean
     */
    public function exists($user_id)
    {
        return $this->db->table(self::TABLE)->eq('id', $user_id)->exists();
    }

    /**
     * Return true if the user is active
     *
     * @access public
     * @param  integer    $user_id   User id
     * @return boolean
     */
    public function isActive($user_id)
    {
        return $this->db->table(self::TABLE)->eq('id', $user_id)->eq('is_active', 1)->exists();
    }

    /**
     * Get query to fetch all users
     *
     * @access public
     * @return \PicoDb\Table
     */
    public function getQuery()
    {
        return $this->db->table(self::TABLE);
    }

    /**
     * Return true is the given user id is administrator
     *
     * @access public
     * @param  integer   $user_id   User id
     * @return boolean
     */
    public function isAdmin($user_id)
    {
        return $this->userSession->isAdmin() ||  // Avoid SQL query if connected
               $this->db
                    ->table(UserModel::TABLE)
                    ->eq('id', $user_id)
                    ->eq('role', Role::APP_ADMIN)
                    ->exists();
    }

    /**
     * Get a specific user by id
     *
     * @access public
     * @param  integer  $user_id  User id
     * @return array
     */
    public function getById($user_id)
    {
        return $this->db->table(self::TABLE)->eq('id', $user_id)->findOne();
    }

    /**
     * Get a specific user by the Google id
     *
     * @access public
     * @param  string  $externalIdColumn
     * @param  string  $externalId
     * @return array|boolean
     */
    public function getByExternalId($externalIdColumn, $externalId)
    {
        if (empty($externalId)) {
            return false;
        }

        if (! $this->db->isValidIdentifier($externalIdColumn)) {
            throw new InvalidArgumentException('Invalid external id column name');
        }

        return $this->db->table(self::TABLE)->eq($externalIdColumn, $externalId)->findOne();
    }

    /**
     * Get a specific user by the username
     *
     * @access public
     * @param  string  $username  Username
     * @return array
     */
    public function getByUsername($username)
    {
        return $this->db->table(self::TABLE)->eq('username', $username)->findOne();
    }

    /**
     * Get user_id by username
     *
     * @access public
     * @param  string  $username  Username
     * @return integer
     */
    public function getIdByUsername($username)
    {
        return $this->db->table(self::TABLE)->eq('username', $username)->findOneColumn('id');
    }

    /**
     * Get a specific user by the email address
     *
     * @access public
     * @param  string  $email  Email
     * @return array|boolean
     */
    public function getByEmail($email)
    {
        if (empty($email)) {
            return false;
        }

        return $this->db->table(self::TABLE)->eq('email', $email)->findOne();
    }

    /**
     * Fetch user by using the token
     *
     * @access public
     * @param  string   $token    Token
     * @return array|boolean
     */
    public function getByToken($token)
    {
        if (empty($token)) {
            return false;
        }

        return $this->db
            ->table(self::TABLE)
            ->eq('token', $token)
            ->eq('is_active', 1)
            ->findOne();
    }

    /**
     * Get all users
     *
     * @access public
     * @return array
     */
    public function getAll()
    {
        return $this->getQuery()->asc('username')->findAll();
    }

    /**
     * Get the number of users
     *
     * @access public
     * @return integer
     */
    public function count()
    {
        return $this->db->table(self::TABLE)->count();
    }

    /**
     * List all users (key-value pairs with id/username)
     *
     * @access public
     * @param  boolean  $prepend  Prepend "All users"
     * @return array
     */
    public function getActiveUsersList($prepend = false)
    {
        $users = $this->db->table(self::TABLE)->eq('is_active', 1)->columns('id', 'username', 'name')->findAll();
        $listing = $this->prepareList($users);

        if ($prepend) {
            return array(UserModel::EVERYBODY_ID => t('Everybody')) + $listing;
        }

        return $listing;
    }

    /**
     * Common method to prepare a user list
     *
     * @access public
     * @param  array     $users    Users list (from database)
     * @return array               Formated list
     */
    public function prepareList(array $users)
    {
        $result = array();

        foreach ($users as $user) {
            $result[$user['id']] = $this->helper->user->getFullname($user);
        }

        asort($result);

        return $result;
    }

    /**
     * Prepare values before an update or a create
     *
     * @access public
     * @param  array    $values    Form values
     */
    public function prepare(array &$values)
    {
        if (isset($values['password'])) {
            if (! empty($values['password'])) {
                $values['password'] = \password_hash($values['password'], PASSWORD_BCRYPT);
            } else {
                unset($values['password']);
            }
        }

        if (isset($values['username'])) {
            $values['username'] = trim($values['username']);
        }

        $this->helper->model->removeFields($values, array('confirmation', 'current_password'));
        $this->helper->model->resetFields($values, array('is_ldap_user', 'disable_login_form'));
        $this->helper->model->convertNullFields($values, array('gitlab_id'));
        $this->helper->model->convertIntegerFields($values, array('gitlab_id'));
    }

    /**
     * Add a new user in the database
     *
     * @access public
     * @param  array  $values  Form values
     * @return boolean|integer
     */
    public function create(array $values)
    {
        $this->prepare($values);
        return $this->db->table(self::TABLE)->persist($values);
    }

    /**
     * Modify a new user
     *
     * @access public
     * @param  array  $values  Form values
     * @return boolean
     */
    public function update(array $values)
    {
        $this->prepare($values);
        $updates = $values;
        unset($updates['id']);
        $result = $this->db->table(self::TABLE)->eq('id', $values['id'])->update($updates);

        // prepare() removed the field if no new password was submitted
        $credentialsChanged = $result && (isset($values['password']) || isset($values['twofactor_secret']));

        if ($credentialsChanged) {
            $this->rememberMeSessionModel->removeAll($values['id']);
        }

        $this->userSession->refresh($values['id'], $credentialsChanged);
        return $result;
    }

    /**
     * Disable a specific user
     *
     * @access public
     * @param  integer  $user_id
     * @return boolean
     */
    public function disable($user_id)
    {
        $this->db->startTransaction();
        $result1 = $this->db->table(self::TABLE)->eq('id', $user_id)->update(array(
            'is_active' => 0,
            'token' => '',
        ));
        $result2 = $this->db->table(ProjectModel::TABLE)->eq('is_private', 1)->eq('owner_id', $user_id)->update(array('is_active' => 0));
        $this->db->closeTransaction();
        return $result1 && $result2;
    }

    /**
     * Enable a specific user
     *
     * @access public
     * @param  integer  $user_id
     * @return boolean
     */
    public function enable($user_id)
    {
        return $this->db->table(self::TABLE)->eq('id', $user_id)->update(array('is_active' => 1));
    }

    /**
     * Remove a specific user
     *
     * @access public
     * @param  integer  $user_id  User id
     * @return boolean
     */
    public function remove($user_id)
    {
        $this->avatarFileModel->remove($user_id);

        return $this->db->transaction(function (Database $db) use ($user_id) {

            // All assigned tasks are now unassigned (no foreign key)
            if (! $db->table(TaskModel::TABLE)->eq('owner_id', $user_id)->update(array('owner_id' => 0))) {
                return false;
            }

            // All assigned subtasks are now unassigned (no foreign key)
            if (! $db->table(SubtaskModel::TABLE)->eq('user_id', $user_id)->update(array('user_id' => 0))) {
                return false;
            }

            // All comments are not assigned anymore (no foreign key)
            if (! $db->table(CommentModel::TABLE)->eq('user_id', $user_id)->update(array('user_id' => 0))) {
                return false;
            }

            // All private projects are removed
            $project_ids = $db->table(ProjectModel::TABLE)
                ->eq('is_private', 1)
                ->eq(ProjectUserRoleModel::TABLE.'.user_id', $user_id)
                ->join(ProjectUserRoleModel::TABLE, 'project_id', 'id')
                ->findAllByColumn(ProjectModel::TABLE.'.id');

            if (! empty($project_ids)) {
                $db->table(ProjectModel::TABLE)->in('id', $project_ids)->remove();
            }

            // Finally remove the user
            if (! $db->table(UserModel::TABLE)->eq('id', $user_id)->remove()) {
                return false;
            }
        });
    }

    /**
     * Enable public access for a user
     *
     * @access public
     * @param  integer   $user_id   User id
     * @return bool
     */
    public function enablePublicAccess($user_id)
    {
        return $this->db
                    ->table(self::TABLE)
                    ->eq('id', $user_id)
                    ->save(array('token' => Token::getToken()));
    }

    /**
     * Disable public access for a user
     *
     * @access public
     * @param  integer   $user_id    User id
     * @return bool
     */
    public function disablePublicAccess($user_id)
    {
        return $this->db
                    ->table(self::TABLE)
                    ->eq('id', $user_id)
                    ->save(array('token' => ''));
    }

    /**
     * Get or create user id by using an external id (Google, GitHub, etc.)
     *
     * @param  string    $username            Username
     * @param  string    $name                Full name
     * @param  string    $externalIdColumn    Column name for the external id (e.g. google_id, github_id, etc.)
     * @param  string    $externalId          External id (e.g. Google id, GitHub id, etc.)
     * @return integer                        User id, 0 when a local account already uses this username
     */
    public function getOrCreateExternalUserId($username, $name, $externalIdColumn, $externalId)
    {
        if (! $this->db->isValidIdentifier($externalIdColumn)) {
            throw new InvalidArgumentException('Invalid external id column name');
        }

        $user = $this->db->table(self::TABLE)->columns('id', 'is_ldap_user')->eq($externalIdColumn, $externalId)->findOne();

        if (! empty($user)) {
            if ($this->isLocalUserConflict($externalIdColumn, $user)) {
                $this->logger->error('External user "'.$externalId.'" not linked: a local account already uses this username, mark it as a remote user to link it');
                return 0;
            }

            return $user['id'];
        }

        return $this->create(array(
            'username' => $username,
            'name' => $name,
            'is_ldap_user' => 1,
            $externalIdColumn => $externalId,
        ));
    }

    /**
     * Return true if an external user matched by username would take over a local account
     *
     * Anyone allowed to create a local account chooses its username, so a matching username
     * does not prove that the local account belongs to the remote identity.
     * Administrators link such an account by marking it as a remote user.
     *
     * @access public
     * @param  string  $externalIdColumn    Column used to match the external user
     * @param  array   $user                Local user found with this column
     * @return boolean
     */
    public function isLocalUserConflict($externalIdColumn, array $user)
    {
        return $externalIdColumn === 'username' && empty($user['is_ldap_user']);
    }
}
