<?php

namespace App\Http\Controllers;

use App\Exceptions\DuplicateEmailException;
use App\Exceptions\InvalidIdException;
use App\Exceptions\ResourceNotFoundException;
use App\Http\Requests\UserProfile\StoreUserProfileRequest;
use App\Http\Requests\UserProfile\UpdateUserProfileRequest;
use App\Services\UserProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Users')]
class UserProfileController extends Controller
{
    public function __construct(
        private readonly UserProfileService $userProfileService,
    ) {}

    #[OA\Post(
        path: '/users',
        summary: 'Create user',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'John Doe'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'john@mail.com'),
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
            $profile = $this->userProfileService->create($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'User profile created successfully',
                'data' => $profile,
            ], 201);
        } catch (DuplicateEmailException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        }
    }

    #[OA\Get(
        path: '/users',
        summary: 'List users',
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
        $result = $this->userProfileService->getAll(
            page: (int) $request->query('page', 1),
            limit: (int) $request->query('limit', 10),
            age: $request->filled('age') ? (int) $request->query('age') : null,
        );

        return response()->json([
            'success' => true,
            'data' => $result['data'],
            'pagination' => [
                'total' => $result['total'],
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total_pages' => $result['total_pages'],
            ],
        ]);
    }

    #[OA\Get(
        path: '/users/{id}',
        summary: 'Get user',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'User found'),
            new OA\Response(response: 400, description: 'Invalid ID'),
            new OA\Response(response: 404, description: 'User not found'),
        ]
    )]
    public function show(string $id): JsonResponse
    {
        try {
            $profile = $this->userProfileService->getById($id);

            return response()->json([
                'success' => true,
                'data' => $profile,
            ]);
        } catch (InvalidIdException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (ResourceNotFoundException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    #[OA\Put(
        path: '/users/{id}',
        summary: 'Update user',
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string')),
        ],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Jane Doe'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'jane@mail.com'),
                    new OA\Property(property: 'age', type: 'integer', example: 28),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'User updated'),
            new OA\Response(response: 404, description: 'User not found'),
            new OA\Response(response: 409, description: 'Email already exists'),
        ]
    )]
    public function update(UpdateUserProfileRequest $request, string $id): JsonResponse
    {
        try {
            $profile = $this->userProfileService->update($id, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'User profile updated successfully',
                'data' => $profile,
            ]);
        } catch (InvalidIdException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (ResourceNotFoundException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        } catch (DuplicateEmailException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 409);
        }
    }

    #[OA\Delete(
        path: '/users/{id}',
        summary: 'Delete user',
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
        try {
            $this->userProfileService->delete($id);

            return response()->json([
                'success' => true,
                'message' => 'User profile deleted successfully',
            ]);
        } catch (InvalidIdException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (ResourceNotFoundException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }
}
