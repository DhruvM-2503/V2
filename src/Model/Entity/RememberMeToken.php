<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class RememberMeToken extends Entity
{
    protected array $_accessible = [
        'user_id' => true,
        'selector' => true,
        'hashed_validator' => true,
        'expires_at' => true,
        'created' => true,
        'modified' => true,
    ];
}
