<?php
declare(strict_types=1);

namespace App\Authenticator;

use Authentication\Authenticator\AbstractAuthenticator;
use Authentication\Authenticator\Result;
use Cake\ORM\TableRegistry;
use Psr\Http\Message\ServerRequestInterface;
use Cake\I18n\FrozenTime;
use Cake\Http\Cookie\Cookie;

class RememberMeAuthenticator extends AbstractAuthenticator
{
    public function authenticate(ServerRequestInterface $request): Result
    {
        $cookie = $request->getCookie('remember_me');
        if (!$cookie) {
            return new Result(null, Result::FAILURE_CREDENTIALS_INVALID);
        }

        $parts = explode(':', $cookie);
        if (count($parts) !== 2) {
            return new Result(null, Result::FAILURE_CREDENTIALS_INVALID);
        }

        [$selector, $validator] = $parts;

        $rememberMeTable = TableRegistry::getTableLocator()->get('RememberMeTokens');
        $token = $rememberMeTable->find()
            ->where(['selector' => $selector])
            ->first();

        if (!$token || $token->expires_at < FrozenTime::now()) {
            return new Result(null, Result::FAILURE_CREDENTIALS_INVALID);
        }

        if (!password_verify($validator, $token->hashed_validator)) {
            return new Result(null, Result::FAILURE_CREDENTIALS_INVALID);
        }

        $usersTable = TableRegistry::getTableLocator()->get('Users');
        $user = $usersTable->get($token->user_id);

        // Check if user is active
        if ($user->status === 'inactive') {
            return new Result(null, Result::FAILURE_CREDENTIALS_INVALID);
        }

        // Rotate token for security
        // $this->rotateToken($token, $user->id);

        return new Result($user, Result::SUCCESS);
    }

    protected function rotateToken($oldToken, $userId, ServerRequestInterface $request): void    
    {
        $rememberMeTable = TableRegistry::getTableLocator()->get('RememberMeTokens');
        $rememberMeTable->delete($oldToken);

        $selector = bin2hex(random_bytes(8));
        $validator = bin2hex(random_bytes(32));
        $hashedValidator = password_hash($validator, PASSWORD_DEFAULT);
        $expires = FrozenTime::now()->addMonths(1);

        $token = $rememberMeTable->newEntity([
            'user_id' => $userId,
            'selector' => $selector,
            'hashed_validator' => $hashedValidator,
            'expires_at' => $expires
        ]);
        $rememberMeTable->save($token);
    }
}