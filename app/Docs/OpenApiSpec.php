<?php

namespace App\Docs;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'Banco Core',
    version: '1.0.0',
    description: 'Banco Core web and API endpoints. Browser transfers retain session and CSRF protection; API transfers use Sanctum Bearer tokens.',
)]
#[OA\Server(url: '/')]
#[OA\SecurityScheme(
    securityScheme: 'sanctumBearer',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum personal access token',
    description: 'Token issued through the session- and CSRF-protected POST /api/tokens endpoint. Requires transfer:execute ability and manage-accounts permission.',
)]
#[OA\SecurityScheme(
    securityScheme: 'sessionCookie',
    type: 'apiKey',
    in: 'cookie',
    name: 'sistema-bancario-core-session',
    description: 'Authenticated Laravel web session cookie (the default derived from APP_NAME); it may be overridden by SESSION_COOKIE. The user must also have the manage-accounts permission.',
)]
class OpenApiSpec {}
