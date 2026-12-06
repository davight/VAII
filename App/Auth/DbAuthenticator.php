<?php

namespace App\Auth;

use App\Models\User;
use Framework\Auth\AppUser;
use Framework\Auth\SessionAuthenticator;
use Framework\Core\IIdentity;

/**
 * Authenticates users against the users table.
 */
class DbAuthenticator extends SessionAuthenticator
{
    protected function authenticate(string $username, string $password): ?IIdentity
    {
        $user = User::findByUsername($username);
        return $user !== null && password_verify($password, $user->passwordHash) ? $user : null;
    }

    public function login(string $username, string $password): bool
    {
        $logged = parent::login($username, $password);
        if ($logged) {
            session_regenerate_id(true); // prevents session fixation
        }
        return $logged;
    }

    /**
     * Reloads the user from the database, so that a role change or account deletion applies immediately.
     */
    public function getUser(): AppUser
    {
        $stored = parent::getUser()->getIdentity();
        return new AppUser($stored instanceof User ? User::getOne($stored->id) : null);
    }
}
