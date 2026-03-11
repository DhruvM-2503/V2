<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Notification extends Entity
{
    protected array $_accessible = [
        'user_id' => true,
        'type' => true,
        'message' => true,
        'link' => true,
        'is_read' => true,
        'created' => true,
        'modified' => true,
        'user' => true,
    ];
}