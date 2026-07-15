<?php

namespace App\Services;

use App\Exceptions\DuplicateEmailException;
use App\Exceptions\InvalidIdException;
use App\Exceptions\ResourceNotFoundException;
use App\Models\UserProfile;
use App\Repositories\Contracts\UserProfileRepositoryInterface;

class UserProfileService
{
    public function __construct(
        private readonly UserProfileRepositoryInterface $userProfileRepository,
    ) {}

    public function create(array $data): UserProfile
    {
        $this->ensureUniqueEmail($data['email']);

        return $this->userProfileRepository->create($data);
    }

    public function getAll(int $page = 1, int $limit = 10, ?int $age = null): array
    {
        $page = max(1, $page);
        $limit = min(100, max(1, $limit));

        return $this->userProfileRepository->paginate($page, $limit, $age);
    }

    public function getById(string $id): UserProfile
    {
        $this->validateObjectId($id);

        $profile = $this->userProfileRepository->findById($id);

        if (! $profile) {
            throw new ResourceNotFoundException('User profile not found');
        }

        return $profile;
    }

    public function update(string $id, array $data): UserProfile
    {
        $profile = $this->getById($id);

        if (isset($data['email'])) {
            $this->ensureUniqueEmail($data['email'], $id);
        }

        if (empty($data)) {
            throw new \InvalidArgumentException('No valid fields provided for update');
        }

        return $this->userProfileRepository->update($profile, $data);
    }

    public function delete(string $id): void
    {
        $profile = $this->getById($id);
        $this->userProfileRepository->delete($profile);
    }

    private function validateObjectId(string $id): void
    {
        if (! preg_match('/^[a-f\d]{24}$/i', $id)) {
            throw new InvalidIdException('Invalid user ID');
        }
    }

    private function ensureUniqueEmail(string $email, ?string $excludeId = null): void
    {
        if ($this->userProfileRepository->emailExists($email, $excludeId)) {
            throw new DuplicateEmailException('A record with this email already exists');
        }
    }
}
