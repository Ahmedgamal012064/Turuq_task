<?php

namespace App\Repositories;

use App\Models\UserProfile;
use App\Repositories\Contracts\UserProfileRepositoryInterface;
use Illuminate\Support\Collection;

class UserProfileRepository implements UserProfileRepositoryInterface
{
    public function create(array $data): UserProfile
    {
        return UserProfile::create($data);
    }

    public function findById(string $id): ?UserProfile
    {
        return UserProfile::find($id);
    }

    public function update(UserProfile $profile, array $data): UserProfile
    {
        $profile->update($data);

        return $profile->fresh();
    }

    public function delete(UserProfile $profile): bool
    {
        return (bool) $profile->delete();
    }

    public function emailExists(string $email, ?string $excludeId = null): bool
    {
        $query = UserProfile::where('email', strtolower(trim($email)));

        if ($excludeId) {
            $query->where('_id', '!=', $excludeId);
        }

        return $query->exists();
    }

    public function paginate(int $page, int $limit, ?int $age = null): array
    {
        $skip = ($page - 1) * $limit;

        $query = UserProfile::query();

        if ($age !== null) {
            $query->where('age', $age);
        }

        $total = $query->count();

        /** @var Collection<int, UserProfile> $profiles */
        $profiles = $query->orderBy('created_at', 'desc')
            ->skip($skip)
            ->take($limit)
            ->get();

        return [
            'data' => $profiles,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => (int) ceil($total / $limit),
        ];
    }
}
