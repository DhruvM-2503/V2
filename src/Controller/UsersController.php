<?php
declare(strict_types=1);

namespace App\Controller;
use Cake\Mailer\Mailer;
use Cake\Routing\Router;
use Cake\ORM\TableRegistry;
use Cake\Http\Cookie\Cookie;
use App\Controller\AppController;
use Authentication\PasswordHasher\DefaultPasswordHasher;

/**
 * Users Controller
 *
 * @property \App\Model\Table\UsersTable $Users
 */
class UsersController extends AppController
{
    public function beforeFilter(\Cake\Event\EventInterface $event)
    {
        parent::beforeFilter($event);
        $this->Authentication->addUnauthenticatedActions(['login', 'signup', 'forgotPassword', 'resetPassword', 'checkUsername']);

        // Set layout
        if (in_array($this->request->getParam('action'), ['login', 'signup', 'forgotPassword', 'resetPassword', 'checkUsername'])) {
            $this->viewBuilder()->setLayout('guest');
        } else {
            $this->viewBuilder()->setLayout('default'); 
        }
    }

    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Users->find();
        $users = $this->paginate($query);

        $this->set(compact('users'));
    }

    /**
     * View method
     *
     * @param string|null $id User id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view($id = null)
    {
        $user = $this->Users->get($id, contain: []);
        $this->set(compact('user'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $user = $this->Users->newEmptyEntity();
        if ($this->request->is('post')) {
            $user = $this->Users->patchEntity($user, $this->request->getData());
            if ($this->Users->save($user)) {
                $this->Flash->success(__('The user has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The user could not be saved. Please, try again.'));
        }
        $this->set(compact('user'));
    }

    /**
     * Edit method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     */
    public function edit()
    {
        $userId = $this->request->getAttribute('identity')->getIdentifier();

        $user = $this->Users->get($userId);

        if ($this->request->is(['post', 'put', 'patch'])) {
            $this->viewBuilder()->disableAutoLayout();
            $this->autoRender = false;
            $this->response = $this->response->withType('application/json');
            
            $data = $this->request->getData();
            
            // Check if this is a password change request
            if (isset($data['change_password']) && $data['change_password'] == 1) {
                $oldPassword = $data['old_password'] ?? '';
                
                if (empty($oldPassword)) {
                    return $this->response->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Current password is required'
                    ]));
                }
                
                // Verify old password
                $userEntity = $this->Users->get($userId);
                $hasher = new DefaultPasswordHasher();
                
                if (!$hasher->check($oldPassword, $userEntity->password)) {
                    return $this->response->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Current password is incorrect'
                    ]));
                }
                
                // Validate new password
                $newPassword = $data['new_password'] ?? '';
                $confirmPassword = $data['confirm_password'] ?? '';
                
                // Password strength validation (8+ chars, uppercase, lowercase, number, special)
                $passwordErrors = [];
                if (strlen($newPassword) < 8) {
                    $passwordErrors[] = 'Minimum 8 characters';
                }
                if (!preg_match('/[a-z]/', $newPassword)) {
                    $passwordErrors[] = 'At least 1 lowercase letter';
                }
                if (!preg_match('/[A-Z]/', $newPassword)) {
                    $passwordErrors[] = 'At least 1 uppercase letter';
                }
                if (!preg_match('/[0-9]/', $newPassword)) {
                    $passwordErrors[] = 'At least 1 number';
                }
                if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $newPassword)) {
                    $passwordErrors[] = 'At least 1 special character';
                }
                
                if (!empty($passwordErrors)) {
                    return $this->response->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Password must meet requirements: ' . implode(', ', $passwordErrors)
                    ]));
                }
                
                if ($newPassword !== $confirmPassword) {
                    return $this->response->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'New password and confirm password do not match'
                    ]));
                }
                
                // Update only the password
                $user = $this->Users->patchEntity($user, ['password' => $newPassword]);
                
                if ($this->Users->save($user)) {
                    return $this->response->withStringBody(json_encode([
                        'success' => true,
                        'message' => 'Password updated successfully'
                    ]));
                } else {
                    return $this->response->withStringBody(json_encode([
                        'success' => false,
                        'message' => 'Unable to update password'
                    ]));
                }
            } else {
                // Update profile information
                $user = $this->Users->patchEntity($user, $data);

                if ($this->Users->save($user)) {
                    return $this->response->withStringBody(json_encode([
                        'success' => true,
                        'message' => 'Profile updated successfully'
                    ]));
                }

                // Get validation errors if any
                $errors = $user->getErrors();
                $errorMessage = 'Unable to update profile';
                
                if (!empty($errors)) {
                    $firstError = reset($errors);
                    $errorMessage = is_array($firstError) ? reset($firstError) : $firstError;
                }

                return $this->response->withStringBody(json_encode([
                    'success' => false,
                    'message' => $errorMessage
                ]));
            }
        }

        $this->set(compact('user'));
    }

    /**
     * Delete method
     *
     * @param string|null $id User id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete($id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $user = $this->Users->get($id);
        if ($this->Users->delete($user)) {
            $this->Flash->success(__('The user has been deleted.'));
        } else {
            $this->Flash->error(__('The user could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function login()
    {
        if ($this->request->is('get') && $this->Authentication->getIdentity()) {
            return $this->redirect(['controller' => 'Transactions', 'action' => 'index']);
        }
        $this->viewBuilder()->setLayout('guest');
        $this->request->allowMethod(['get', 'post']);

        $notification = null;
        $errors = []; 
        $session = $this->getRequest()->getSession();

        if ($session->check('SuccessMessage')) {
            $notification = [
                'message' => $session->read('SuccessMessage'),
                'type' => 'success'
            ];
            $session->delete('SuccessMessage');
        }

        if ($this->request->is('post')) {

            $email = $this->request->getData('email');
            $password = $this->request->getData('password');

            // Validate that fields are not empty
            if (empty($email)) {
                $errors['email'] = 'Email is required';
            }
            
            if (empty($password)) {
                $errors['password'] = 'Password is required';
            }

            // Only proceed with authentication if both fields are filled
            if (empty($errors)) {
                $user = $this->Users->find()
                    ->where(['email' => $email])
                    ->first();

                if (!$user) {
                    $errors['email'] = 'Entered email does not exist';
                } elseif ($user->status === 'inactive') {
                    $errors['account'] = 'Your account has been temporarily disabled by the administrator for violating the terms and conditions.';
                } else {
                    $hasher = new DefaultPasswordHasher();
                    if (!$hasher->check($password, $user->password)) {
                        $errors['password'] = 'Incorrect password';
                    } else {
                        // Success - login the user
                        $this->Authentication->setIdentity($user);
                        if ($this->request->getData('remember_me')) {
                            $this->response = $this->_createRememberMeToken($user->id);
                        }

                        $target = $this->request->getQuery('redirect', '/transactions');
                        return $this->redirect($target);
                    }
                }
            }

            $this->set('errors', $errors);
            
            // Keep the submitted email for convenience
            $this->set('submittedEmail', $email);
        }

        $this->set(compact('notification'));
    }

    public function signup()
    {
        $result = $this->Authentication->getResult();
        if ($result && $result->isValid()) {
            return $this->redirect(['controller' => 'Transactions', 'action' => 'index']);
        }
        
        $this->viewBuilder()->setLayout('guest');
        $user = $this->Users->newEmptyEntity();
        $notification = null;

        if ($this->request->is('post')) {
            $user = $this->Users->patchEntity($user, $this->request->getData());

            if ($this->Users->save($user)) {
                $this->getRequest()->getSession()->write('SuccessMessage', 'You have successfully registered!');
                return $this->redirect(['controller' => 'Users', 'action' => 'login']);
            } else {
                $notification = [
                    'message' => 'Please check the form and try again.',
                    'type' => 'danger'
                ];
            }
        }
        $this->set(compact('user', 'notification'));
    }

    public function logout()
    {
        $this->request->allowMethod(['post', 'get']);

        $identity = $this->request->getAttribute('identity');

        if ($identity) {
            $userId = $identity->get('id');

            $rememberMeTable = TableRegistry::getTableLocator()
                ->get('RememberMeTokens');

            $rememberMeTable->deleteAll([
                'user_id' => $userId
            ]);
        }

        $this->Authentication->logout();

        $this->response = $this->response->withExpiredCookie(
            (new Cookie('remember_me'))->withPath($this->getCookiePath())
        );

        $this->getRequest()->getSession()
            ->write('SuccessMessage', 'You have been logged out.');

        return $this->redirect([
            'controller' => 'Users',
            'action' => 'login'
        ]);
    }

    public function forgotPassword()
    {
        $result = $this->Authentication->getResult();
        if ($result && $result->isValid()) {
            return $this->redirect(['controller' => 'Transactions', 'action' => 'index']);
        }
        
        
        $this->viewBuilder()->setLayout('guest');
        $notification = null;

        if ($this->request->is('post')) {
            $email = $this->request->getData('email');
            $user = $this->Users->findByEmail($email)->first();

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $user->password_reset_token = $token;
                $user->password_reset_expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                $this->Users->save($user);

                $resetLink = Router::url(
                    ['controller' => 'Users', 'action' => 'resetPassword', $token],
                    true
                );
            
                // Send the email
                $mailer = new Mailer('default');
                $mailer->setFrom(['milan.queueloop@gmail.com' => 'Cashbook System'])
                    ->setTo($user->email)
                    ->setSubject('Reset Your Password')
                    ->deliver(
                        "Hello {$user->username},\n\n" .
                        "You requested to reset your password. Click the link below to reset it:\n\n" .
                        "{$resetLink}\n\n" .
                        "This link will expire in 1 hour.\n\n" .
                        "If you did not request this, please ignore this email.\n\n" .
                        "Thanks,\nCashbook System"
                    );
                
                $notification = [
                    'message' => 'If your email exists, instructions have been sent.',
                    'type' => 'success'
                ];
            } else {
                $notification = [
                    'message' => 'Please enter a valid email!',
                    'type' => 'danger'
                ];
            }
        }

        $this->set(compact('notification'));
    }

    public function resetPassword($token = null)
    {
        $result = $this->Authentication->getResult();
        if ($result && $result->isValid()) {
            return $this->redirect(['controller' => 'Transactions', 'action' => 'index']);
        }
        
        $this->viewBuilder()->setLayout('guest');
        $notification = null;

        if (!$token) {
            $this->Flash->error('Invalid reset link.');
            return $this->redirect(['action' => 'forgotPassword']);
        }

        $user = $this->Users->findByPasswordResetToken($token)->first();

        if (!$user || $user->password_reset_expires->isPast()) {
            $this->Flash->error('Invalid or expired reset link.');
            return $this->redirect(['action' => 'forgotPassword']);
        }

        if ($this->request->is(['post', 'put'])) {
            $data = $this->request->getData();

            if ($data['password'] !== $data['confirm_password']) {
                $notification = [
                    'message' => 'Passwords do not match.',
                    'type' => 'danger'
                ];
            } else {
                $user = $this->Users->patchEntity($user, ['password' => $data['password']]);
                $user->password_reset_token = null;
                $user->password_reset_expires = null;

                if ($this->Users->save($user)) {
                    $this->Flash->success('Password has been reset successfully!');
                    return $this->redirect(['action' => 'login']);
                } else {
                    $notification = [
                        'message' => 'Unable to reset password. Try again.',
                        'type' => 'danger'
                    ];
                }
            }
        }

        $this->set(compact('user', 'notification'));
    }

    public function checkUsername()
    {
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        if (!$this->request->is('ajax')) {
            return $this->response->withStringBody(json_encode([
                'available' => false,
                'error' => 'Invalid request'
            ]));
        }
        
        $username = $this->request->getData('username');
        
        if (empty($username) || strlen($username) < 5) {
            return $this->response->withStringBody(json_encode([
                'available' => false,
                'error' => 'Username must be at least 5 characters'
            ]));
        }
        
        $existingUser = $this->Users->find()
            ->where(['username' => $username])
            ->first();
        
        return $this->response->withStringBody(json_encode([
            'available' => $existingUser === null
        ]));
    }

    public function checkUsernameForProfile()
    {
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        if (!$this->request->is('ajax')) {
            return $this->response->withStringBody(json_encode([
                'available' => false,
                'error' => 'Invalid request'
            ]));
        }
        
        $username = $this->request->getData('username');
        $currentUserId = $this->Authentication->getIdentity()->id; // Get from session
        
        if (empty($username) || strlen($username) < 5) {
            return $this->response->withStringBody(json_encode([
                'available' => false,
                'error' => 'Username must be at least 5 characters'
            ]));
        }
        
        // Check if username exists AND it belongs to a DIFFERENT user
        $existingUser = $this->Users->find()
            ->where([
                'username' => $username,
                'id !=' => $currentUserId
            ])
            ->first();
        
        return $this->response->withStringBody(json_encode([
            'available' => $existingUser === null
        ]));
    }

    public function checkEmailForProfile()
    {
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');
        
        if (!$this->request->is('ajax')) {
            return $this->response->withStringBody(json_encode([
                'available' => false,
                'error' => 'Invalid request'
            ]));
        }
        
        $email = $this->request->getData('email');
        $currentUserId = $this->Authentication->getIdentity()->id;
        
        $emailPattern = '/^[^\s@]+@[^\s@]+\.[^\s@]+$/';
        if (empty($email) || !preg_match($emailPattern, $email)) {
            return $this->response->withStringBody(json_encode([
                'available' => false,
                'error' => 'Enter a valid email address'
            ]));
        }
        
        $existingUser = $this->Users->find()
            ->where([
                'email' => $email,
                'id !=' => $currentUserId
            ])
            ->first();
        
        return $this->response->withStringBody(json_encode([
            'available' => $existingUser === null
        ]));
    }

    /**
     * Verify current password (AJAX)
     */
    public function verifyPassword()
    {
        $this->request->allowMethod(['post']);
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json');

        $userId = $this->Authentication->getIdentity()->id;
        $password = $this->request->getData('password');

        if (empty($password)) {
            return $this->response->withStringBody(json_encode([
                'valid' => false,
                'error' => 'Password is required'
            ]));
        }

        try {
            $user = $this->Users->get($userId);

            $hasher = new DefaultPasswordHasher();
            $isValid = $hasher->check($password, $user->password);

            return $this->response->withStringBody(json_encode([
                'valid' => $isValid
            ]));

        } catch (\Exception $e) {
            return $this->response->withStringBody(json_encode([
                'valid' => false,
                'error' => 'Error verifying password'
            ]));
        }
    }

}