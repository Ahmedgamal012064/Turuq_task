<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserProfile\StoreUserProfileRequest;
use App\Http\Requests\UserProfile\UpdateUserProfileRequest;
use App\Models\UserProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Users', description: 'User profile management endpoints')]
class UserProfileController extends Controller
{
    #[OA\Post(
        path: '/users',
        summary: 'Create a new user profile',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@example.com'),
                    new OA\Property(property: 'age', type: 'integer', example: 30),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'User created'),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(response: 409, description: 'Email already exists'),
        ]
    )]
    public function store(StoreUserProfileRequest $request): JsonResponse
    {
        try {
            $profile = UserProfile::create($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'User profile created successfully',
                'data' => $profile,
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        }
    }

    #[OA\Get(
        path: '/users',
        summary: 'Get all user profiles with pagination and optional age filter',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 10)),
            new OA\Parameter(name: 'age', in: 'query', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of users'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $limit = min(100, max(1, (int) $request->query('limit', 10)));
        $skip = ($page - 1) * $limit;

        $query = UserProfile::query();

        if ($request->filled('age')) {
            $query->where('age', (int) $request->query('age'));
        }

        $total = $query->count();
        $profiles = $query->orderBy('created_at', 'desc')
            ->skip($skip)
            ->take($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $profiles,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => (int) ceil($total / $limit),
            ],
        ]);
    }

    #[OA\Get(
        path: '/users/{id}',
        summary: 'Get a user profile by ID',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'User found'),
            new OA\Response(response: 404, description: 'User not found'),
        ]
    )]
    public function show(string $id): JsonResponse
    {
        if (! $this->isValidObjectId($id)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid user ID',
            ], 400);
        }

        $profile = UserProfile::find($id);

        if (! $profile) {
            return response()->json([
                'success' => false,
                'message' => 'User profile not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $profile,
        ]);
    }

    #[OA\Put(
        path: '/users/{id}',
        summary: 'Update a user profile',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Jane Doe'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'jane@example.com'),
                    new OA\Property(property: 'age', type: 'integer', example: 28),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'User updated'),
            new OA\Response(response: 404, description: 'User not found'),
        ]
    )]
    public function update(UpdateUserProfileRequest $request, string $id): JsonResponse
    {
        if (! $this->isValidObjectId($id)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid user ID',
            ], 400);
        }

        $profile = UserProfile::find($id);

        if (! $profile) {
            return response()->json([
                'success' => false,
                'message' => 'User profile not found',
            ], 404);
        }

        try {
            $profile->update($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'User profile updated successfully',
                'data' => $profile->fresh(),
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        }
    }

    #[OA\Delete(
        path: '/users/{id}',
        summary: 'Delete a user profile',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'User deleted'),
            new OA\Response(response: 404, description: 'User not found'),
        ]
    )]
    public function destroy(string $id): JsonResponse
    {
        if (! $this->isValidObjectId($id)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid user ID',
            ], 400);
        }

        $profile = UserProfile::find($id);

        if (! $profile) {
            return response()->json([
                'success' => false,
                'message' => 'User profile not found',
            ], 404);
        }

        $profile->delete();

        return response()->json([
            'success' => true,
            'message' => 'User profile deleted successfully',
        ]);
    }

    private function isValidObjectId(string $id): bool
    {
        return preg_match('/^[a-f\d]{24}$/i', $id) === 1;
    }
}
