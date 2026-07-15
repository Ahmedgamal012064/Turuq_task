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

    public static function boot(): void
    {
        parent::boot();

        static::creating(function (UserProfile $profile) {
            static::ensureUniqueEmail($profile->email);
        });

        static::updating(function (UserProfile $profile) {
            if ($profile->isDirty('email')) {
                static::ensureUniqueEmail($profile->email, $profile->getKey());
            }
        });
    }

    protected static function ensureUniqueEmail(string $email, mixed $excludeId = null): void
    {
        $query = static::where('email', strtolower(trim($email)));

        if ($excludeId) {
            $query->where('_id', '!=', $excludeId);
        }

        if ($query->exists()) {
            throw new \InvalidArgumentException('A record with this email already exists');
        }
    }
}
