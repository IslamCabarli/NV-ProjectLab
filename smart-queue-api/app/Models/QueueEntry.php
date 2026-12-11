<?php

    namespace App\Models;

    use App\Enums\QueueStatus;
    use Illuminate\Database\Eloquent\Model;

    class QueueEntry extends Model
    {
        protected $fillable = ['name', 'status', 'called_at'];

        protected function casts(): array
        {
            return [
                'status' => QueueStatus::class,
                'called_at' => 'datetime',
            ];
        }
    }
