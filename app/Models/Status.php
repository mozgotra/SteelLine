<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
#[Guarded([])]
class Status extends Model
{
public const TITLES = ['новая', 'в работе', 'выполнена', 'отклонена'];
 
public const NEW = 'новая';
 
public const REJECTED = 'отклонена';

public const IN_WORK = 'в работе';

 
    public function Repair()
    {
        return $this->hasMany(Repair::class);
    }
}
