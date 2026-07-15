<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class UserProfile extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'user_profiles';

    protected $fillable = [
        'name',
        'email',
        'age',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
