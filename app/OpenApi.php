<?php

namespace App;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'User Profile API',
    version: '1.0.0',
    description: 'RESTful API for managing user profiles with JWT authentication'
)]
#[OA\Server(
    url: 'http://localhost:8000',
    description: 'Local development server'
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT'
)]
class OpenApi
{
}
