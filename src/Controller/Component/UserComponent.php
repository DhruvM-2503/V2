<?php
declare(strict_types=1);

namespace App\Controller\Component;

use Cake\Controller\Component;
use Cake\ORM\TableRegistry;

class UserComponent extends Component
{
    /**
     * Get the latest user data directly from the database
     */
    public function getUser()
    {
        $identity = $this->getController()
                         ->getRequest()
                         ->getAttribute('identity');
        if (!$identity) {
            return null;
        }

        // Fetch fresh user data from DB using the primary key
        $usersTable = TableRegistry::getTableLocator()->get('Users');
        return $usersTable->get($identity->getIdentifier());
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn(): bool
    {
        return (bool)$this->getUser();
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        $user = $this->getUser();
        return $user && $user->role === 'admin';
    }
}
