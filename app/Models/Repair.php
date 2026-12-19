<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;

#[Guarded([])]
class Repair extends Model
{
    public const WORKSHOPS = ['Доменный цех', 'Сталеплавильный цех', 'Прокатный цех', 'Литейный цех'];

    public const EQUIPMENT = ['Доменная печь', 'Конвертер', 'Прокатный стан', 'Мостовой кран', 'Ленточный конвейер'];

    /** Первый приоритет выбран в форме по умолчанию */
    public const PRIORITIES = ['плановый', 'срочный', 'аварийный'];

    public function User()
    {
        return $this->belongsTo(User::class);
    }
    public function Status()
    {
        return $this->belongsTo(Status::class);
    }
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }
}
