<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link      https://cakephp.org CakePHP(tm) Project
 * @since     0.2.9
 * @license   https://opensource.org/licenses/mit-license.php MIT License
 */
namespace App\Controller;

use Cake\I18n\FrozenTime;
use Cake\ORM\TableRegistry;
use Cake\Http\Cookie\Cookie;
use Cake\Event\EventInterface;
use Cake\Controller\Controller;
use App\Controller\Trait\PermissionTrait;
use Cake\Core\Configure;


/**
 * Application Controller
 *
 * Add your application-wide methods in the class below, your controllers
 * will inherit them.
 *
 * @link https://book.cakephp.org/5/en/controllers.html#the-app-controller
 */
class AppController extends Controller
{
    use PermissionTrait;
    
    public function beforeFilter(\Cake\Event\EventInterface $event)
    {
        parent::beforeFilter($event);
        
        $action = $this->request->getParam('action');
        if (in_array($action, ['login', 'logout'])) {
            return;
        }
        
        $user = $this->Authentication->getIdentity();
        if ($user) {
            $usersTable = \Cake\ORM\TableRegistry::getTableLocator()->get('Users');
            $freshUser = $usersTable->get($user->id);
            
            if ($freshUser->status === 'inactive') {
                $this->Authentication->logout();
                $this->Flash->error('Your account has been temporarily disabled by the administrator for violating the terms and conditions.');
                return $this->redirect(['controller' => 'Users', 'action' => 'login']);
            }
        }
    }

    public function beforeRender(EventInterface $event)
    {
        $this->set('systemName', Configure::read('App.name'));
        parent::beforeRender($event);

        if ($this->components()->has('User')) {
            $this->set('authUser', $this->User->getUser());
            $this->set('isAdmin', $this->User->isAdmin());
        } else {
            $this->set('authUser', null);
            $this->set('isAdmin', false);
        }

        if ($this->request->getAttribute('identity')) {
            $unreadCount = $this->getUnreadNotificationCount();
            $this->set('unreadNotificationCount', $unreadCount);
            
            // Get accessible cashbooks for the dropdown menu
            $accessibleCashbooks = $this->getAvailableCashbooks();
            $userId = $this->Authentication->getIdentity()->id;
            
            $cashbookMenuItems = [];
            foreach ($accessibleCashbooks as $cashbook) {
                $encodedId = $this->encodeCashbookId($cashbook->id); 
                $cashbookMenuItems[$encodedId] = $cashbook->name . 
                    ($cashbook->user_id == $userId ? ' (Owner)' : ' (Member)');
            }
            
            $this->set('cashbookMenuItems', $cashbookMenuItems);
            // ============ END ADD ============
            
        } else {
            $this->set('unreadNotificationCount', 0);
            $this->set('cashbookMenuItems', []); // Empty array when not logged in
        }
    }

    protected function getCookiePath(): string
    {
        return $this->request->getAttribute('base') ?: '/';
    }

    protected function _createRememberMeToken(int $userId): \Cake\Http\Response
    {
        $rememberMeTable = TableRegistry::getTableLocator()->get('RememberMeTokens');

        $rememberMeTable->deleteAll(['user_id' => $userId]);

        $selector = bin2hex(random_bytes(8)); 
        $validator = bin2hex(random_bytes(32)); 
        $hashedValidator = password_hash($validator, PASSWORD_DEFAULT);

        $expires = FrozenTime::now()->addDays(30);

        $tokenEntity = $rememberMeTable->newEntity([
            'user_id' => $userId,
            'selector' => $selector,
            'hashed_validator' => $hashedValidator,
            'expires_at' => $expires,
        ]);
        
        if (!$rememberMeTable->save($tokenEntity)) {
            error_log('Failed to save remember me token for user: ' . $userId);
            return $this->response;
        }

        $cookieValue = $selector . ':' . $validator;

        $cookie = (new Cookie('remember_me'))
            ->withValue($cookieValue)
            ->withExpiry($expires)
            ->withPath($this->getCookiePath())            
            ->withHttpOnly(true)
            ->withSecure(false)
            ->withSameSite('Lax');

        return $this->response->withCookie($cookie);
    }

    protected function isCashbookOwner(int $cashbookId): bool
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        $cashbook = TableRegistry::getTableLocator()->get('Cashbooks')
            ->find()
            ->where(['id' => $cashbookId, 'user_id' => $userId])
            ->first();
            
        return !empty($cashbook);
    }

    /**
     * Require cashbook access - redirect if no access
     */
    protected function requireCashbookAccess(int $cashbookId, bool $ajaxResponse = false): bool
    {
        if (!$this->canAccessCashbook($cashbookId)) {
            if ($ajaxResponse) {
                $this->autoRender = false;
                $this->response = $this->response->withType('application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'You do not have access to this cashbook'
                ]);
                return false;
            } else {
                $this->Flash->error('You do not have access to this cashbook');
                $this->redirect(['controller' => 'Transactions', 'action' => 'index']);
                return false;
            }
        }
        
        return true;
    }

    /**
     * Check specific member permission field
     */
    protected function checkMemberPermission(int $cashbookId, string $permissionField): bool
    {
        $membership = $this->getCashbookMembership($cashbookId);
        
        if (!$membership) {
            return false;
        }
        
        if ($membership['is_owner']) {
            return true;
        }

        // Check specific permission field
        $membershipEntity = $membership['membership'];
        return isset($membershipEntity->{$permissionField}) && 
               $membershipEntity->{$permissionField} === true;
    }

    /**
     * Require specific permission - redirect if no permission
     */
    protected function requirePermission(int $cashbookId, string $permission, bool $ajaxResponse = false): bool
    {
        if (!$this->canPerformAction($cashbookId, $permission)) {
            if ($ajaxResponse) {
                $this->autoRender = false;
                $this->response = $this->response->withType('application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'You do not have permission to perform this action'
                ]);
                return false;
            } else {
                $this->Flash->error('You do not have permission to perform this action');
                $this->redirect(['controller' => 'Transactions', 'action' => 'index']);
                return false;
            }
        }
        
        return true;
    }

    protected function createNotification(int $userId, string $type, string $message, ?array $link = null): void
    {
        $notificationsTable = TableRegistry::getTableLocator()->get('Notifications');
        
        $notification = $notificationsTable->newEmptyEntity();
        $notification->user_id = $userId;
        $notification->type = $type;
        $notification->message = $message;
        
        if ($link) {
            $notification->link = json_encode($link);
        }
        
        $notificationsTable->save($notification);
    }

    protected function getUnreadNotificationCount(): int
    {
        $userId = $this->Authentication->getIdentity()->id;
        
        $notificationsTable = TableRegistry::getTableLocator()->get('Notifications');
        
        return $notificationsTable->find()
            ->where([
                'user_id' => $userId,
                'is_read' => false
            ])
            ->count();
    }

    /**
     * Mark invitation notifications as read
     */
    protected function markInvitationNotificationsRead(int $userId, ?int $invitationId = null): void
    {
        $notificationsTable = TableRegistry::getTableLocator()->get('Notifications');
        
        $conditions = [
            'user_id' => $userId,
            'is_read' => false
        ];
        
        if ($invitationId) {
            $conditions['link LIKE'] = '%' . $invitationId . '%';
        }
        
        $notificationsTable->updateAll(['is_read' => true], $conditions);
    }

    protected function getCashbookMembers(int $cashbookId): array
    {
        try {
            
            $cashbook = TableRegistry::getTableLocator()->get('Cashbooks')->get($cashbookId);
            $members = [];
            
            // Add owner
            $owner = TableRegistry::getTableLocator()->get('Users')->get($cashbook->user_id, [
                'fields' => ['id', 'username', 'email']
            ]);
            $members[] = [
                'id' => $owner->id,
                'username' => $owner->username,
                'email' => $owner->email,
                'is_owner' => true
            ];
            
            // Add active members
            $membersTable = TableRegistry::getTableLocator()->get('CashbookMembers');
            $activeMembers = $membersTable->find()
                ->contain(['Users'])    
                ->where([
                    'CashbookMembers.cashbook_id' => $cashbookId,
                    'CashbookMembers.status' => 'accepted'
                ])
                ->toArray();

            foreach ($activeMembers as $member) {
                if ($member->user) {
                    $members[] = [
                        'id' => $member->user->id,
                        'username' => $member->user->username, 
                        'email' => $member->user->email,
                        'is_owner' => false,
                        'membership' => $member
                    ];
                }
            }
            
            return $members;
            
        } catch (\Exception $e) {
            
            try {
                $cashbook = TableRegistry::getTableLocator()->get('Cashbooks')->get($cashbookId);
                $owner = TableRegistry::getTableLocator()->get('Users')->get($cashbook->user_id, [
                    'fields' => ['id', 'username', 'email']
                ]);
                
                return [
                    [
                        'id' => $owner->id,
                        'username' => $owner->username, 
                        'email' => $owner->email,
                        'is_owner' => true
                    ]
                ];
            } catch (\Exception $e2) {
                return [];
            }
        }
    }

    /**
     * Get user ID by name or email from cashbook members
     */
    protected function getUserIdFromEntryBy(string $entryBy, int $cashbookId): ?int
    {
        try {
            $entryBy = trim($entryBy);
            
            if (empty($entryBy)) {
                return null;
            }
            
            $cashbookMembers = $this->getCashbookMembers($cashbookId);
            
            foreach ($cashbookMembers as $member) {
                $memberName = $member['name'] ?? '';
                $memberEmail = $member['email'] ?? '';
                
                if (strcasecmp($entryBy, $memberName) === 0 || 
                    strcasecmp($entryBy, $memberEmail) === 0) {
                    return (int)$member['id'];
                }
            }
            
            return null;
            
        } catch (\Exception $e) {
            error_log("Error in getUserIdFromEntryBy: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Encode cashbook ID for URL
     * 
     * @param int $id
     * @return string
     */
    protected function encodeCashbookId(int $id): string
    {
        $data = $id . '|' . time();
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Decode cashbook ID from URL
     * 
     * @param string $encodedId
     * @return int|null
     */
    protected function decodeCashbookId(string $encodedId): ?int
    {
        try {
            $decoded = base64_decode(strtr($encodedId, '-_', '+/'));
            if (!$decoded) {
                return null;
            }
            
            $parts = explode('|', $decoded);
            return isset($parts[0]) && is_numeric($parts[0]) ? (int)$parts[0] : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get decoded cashbook ID from request (works for both GET and POST)
     * 
     * @return int|null
     */
    protected function getDecodedCashbookIdFromRequest(): ?int
    {
        $encodedId = $this->request->getQuery('cashbook_id');
        
        if (!$encodedId) {
            $data = $this->request->getData();
            $encodedId = $data['cashbook_id'] ?? null;
        }
        
        if (!$encodedId) {
            return null;
        }
        
        return $this->decodeCashbookId($encodedId);
    }

    /**
     * Initialization hook method.
     *
     * Use this method to add common initialization code like loading components.
     *
     * e.g. `$this->loadComponent('FormProtection');`
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Flash');
        $this->loadComponent('Authentication.Authentication', [
        'logoutRedirect' => '/users/login',  
        'loginRedirect' => '/transactions',  
        'requireIdentity' => true, 
        ]);
        $this->loadComponent('User');

        /*
         * Enable the following component for recommended CakePHP form protection settings.
         * see https://book.cakephp.org/5/en/controllers/components/form-protection.html
         */
        //$this->loadComponent('FormProtection');
    }
}
