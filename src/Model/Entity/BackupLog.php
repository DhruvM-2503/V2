<?php
namespace App\Model\Entity;

use Cake\ORM\Entity;

class BackupLog extends Entity
{
    protected array $_accessible = [
        'user_id'   => true,
        'file_name' => true,
        'status'    => true,
        'created'   => true,
    ];
}
