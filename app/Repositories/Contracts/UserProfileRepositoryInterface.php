<?php

namespace App\Repositories\Contracts;

use App\Models\UserProfile;
use Illuminate\Support\Collection;

interface UserProfileRepositoryInterface
{
    public function create(array $data): UserProfile;

    public function findById(string $id): ?UserProfile;

    public function update(UserProfile $profile, array $data): UserProfile;

    public function delete(UserProfile $profile): bool;

    public function emailExists(string $email, ?string $excludeId = null): bool;

    public function paginate(int $page, int $limit, ?int $age = null): array;
}
