<?php

namespace App\Services;

use App\Exceptions\DuplicateEmailException;
use App\Repositories\Contracts\UserRepositoryInterface;

class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function register(array $data): array
    {
        if ($this->userRepository->emailExists($data['email'])) {
            throw new DuplicateEmailException('Email is already registered');
        }

        $user = $this->userRepository->create($data);
        $token = auth('api')->login($user);

        return [
            'success' => true,
            'message' => 'User registered successfully',
            'token' => $token,
        ];
    }

    public function login(array $credentials): array
    {
        if (! $token = auth('api')->attempt($credentials)) {
            return [
                'success' => false,
                'message' => 'Invalid email or password',
            ];
        }

        return [
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
        ];
    }
}
