<?php

namespace App\Docs;

use OpenApi\Attributes as OA;

#[OA\Post(
    path: '/api/accounts/transfer',
    operationId: 'transferAccountFunds',
    tags: ['Accounts'],
    summary: 'Transfer funds between accounts using a bearer token',
    description: 'Stateless JSON transfer endpoint. Requires a valid Sanctum Bearer token with transfer:execute ability and the manage-accounts permission. The actor is always the token owner. Idempotent retries with the same payload and request_key return the original transaction.',
    security: [['sanctumBearer' => []]],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['source_account_id', 'destination_account_id', 'currency', 'amount', 'request_key'],
            properties: [
                new OA\Property(property: 'source_account_id', type: 'integer', example: 12),
                new OA\Property(property: 'destination_account_id', type: 'integer', example: 24),
                new OA\Property(property: 'currency', type: 'string', enum: ['COP', 'USD'], example: 'COP'),
                new OA\Property(property: 'amount', type: 'string', pattern: '^\\d+\\.\\d{2}$', example: '25.00'),
                new OA\Property(property: 'request_key', type: 'string', maxLength: 255, example: 'transfer-request-123'),
            ],
        ),
    ),
    responses: [
        new OA\Response(response: 201, description: 'Transfer committed or idempotent replay; response includes transaction_id.'),
        new OA\Response(response: 401, description: 'Bearer token is missing, invalid, expired, or revoked.'),
        new OA\Response(response: 403, description: 'Token user lacks manage-accounts permission.'),
        new OA\Response(response: 404, description: 'An account does not exist or is outside the operator scope.'),
        new OA\Response(response: 409, description: 'The idempotency key was reused with a different payload.'),
        new OA\Response(response: 422, description: 'Request validation failed or transfer was rejected by a business rule.'),
    ],
)]
#[OA\Post(
    path: '/accounts/transfer',
    operationId: 'transferAccountFundsWeb',
    tags: ['Accounts'],
    summary: 'Transfer funds using the browser session',
    description: "Browser-facing POST route in Laravel's web middleware group. It requires an authenticated session and the manage-accounts permission. Submit a valid CSRF token in X-CSRF-TOKEN; do not disable CSRF protection. Validation failures and transfer failures redirect back with session errors, while committed transfers redirect to the source account.",
    security: [['sessionCookie' => []]],
    parameters: [new OA\Parameter(
        name: 'X-CSRF-TOKEN',
        in: 'header',
        required: true,
        description: 'CSRF token for the current web session.',
        schema: new OA\Schema(type: 'string'),
    )],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['source_account_id', 'destination_account_id', 'currency', 'amount', 'request_key'],
            properties: [
                new OA\Property(property: 'source_account_id', type: 'integer', example: 12),
                new OA\Property(property: 'destination_account_id', type: 'integer', example: 24),
                new OA\Property(property: 'currency', type: 'string', enum: ['COP', 'USD'], example: 'COP'),
                new OA\Property(property: 'amount', type: 'string', pattern: '^\\d+\\.\\d{2}$', example: '25.00'),
                new OA\Property(property: 'request_key', type: 'string', maxLength: 255, example: 'transfer-request-123'),
            ],
        ),
    ),
    responses: [
        new OA\Response(response: 302, description: 'Browser redirect after a committed transfer, or back with validation/operation errors. Unauthenticated requests redirect to login.'),
        new OA\Response(response: 403, description: 'Authenticated session lacks manage-accounts permission.'),
        new OA\Response(response: 419, description: 'CSRF token is missing or invalid.'),
    ],
)]
#[OA\Post(
    path: '/api/tokens',
    operationId: 'issueStudentApiToken',
    tags: ['Authentication'],
    summary: 'Issue a student API Bearer token',
    description: 'Requires an authenticated browser session, the manage-accounts permission, and a valid Laravel CSRF token. The returned plaintext token is shown only once. Use it as a Bearer token for stateless API calls.',
    security: [['sessionCookie' => []]],
    parameters: [new OA\Parameter(
        name: 'X-CSRF-TOKEN',
        in: 'header',
        required: true,
        description: 'CSRF token for the authenticated browser session.',
        schema: new OA\Schema(type: 'string'),
    )],
    responses: [
        new OA\Response(response: 201, description: 'Token issued; response contains token and token_type.'),
        new OA\Response(response: 302, description: 'No authenticated browser session; redirects to login.'),
        new OA\Response(response: 403, description: 'Authenticated session lacks manage-accounts permission.'),
        new OA\Response(response: 419, description: 'CSRF token is missing or invalid.'),
    ],
)]
#[OA\Delete(
    path: '/api/tokens/current',
    operationId: 'revokeCurrentStudentApiToken',
    tags: ['Authentication'],
    summary: 'Revoke the current Bearer token',
    description: 'Revokes only the Sanctum token used to authenticate this request.',
    security: [['sanctumBearer' => []]],
    responses: [
        new OA\Response(response: 200, description: 'Current token revoked.'),
        new OA\Response(response: 401, description: 'Bearer token is missing, invalid, expired, or revoked.'),
    ],
)]
class TransferEndpoint {}
