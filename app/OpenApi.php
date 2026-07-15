<?php

namespace App;

use OpenApi\Attributes as OA;

#[OA\Info(title: 'User Profile API', version: '1.0.0')]
#[OA\Server(url: 'http://localhost:8000')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT'
)]
class OpenApi
{
}
