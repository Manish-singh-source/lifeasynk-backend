<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'LifeSync API',
    description: 'Send "Accept: application/json". The mobile app signs in with a device and gets a bearer token. '
        .'The web panels call GET /sanctum/csrf-cookie first and then use secure session cookies. '
        .'Every error has the same shape: code, message, field.',
)]
#[OA\Server(url: '/api/v1')]
#[OA\SecurityScheme(securityScheme: 'bearer', type: 'http', scheme: 'bearer')]
#[OA\Components(parameters: [
    new OA\Parameter(parameter: 'Id', name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
    new OA\Parameter(parameter: 'Page', name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, default: 1)),
    new OA\Parameter(parameter: 'PerPage', name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100, default: 25)),
])]
#[OA\Tag(name: 'Auth', description: 'Customer sign-up and sign-in')]
#[OA\Tag(name: 'Admin auth', description: 'Staff sign-in')]
#[OA\Tag(name: 'Admin overview')]
#[OA\Tag(name: 'Admin users', description: 'Customer accounts')]
#[OA\Tag(name: 'Admin audit log')]
#[OA\Schema(schema: 'Error', properties: [
    new OA\Property(property: 'code', type: 'string', example: 'validation_failed'),
    new OA\Property(property: 'message', type: 'string'),
    new OA\Property(property: 'field', type: 'string', nullable: true),
])]
#[OA\Schema(schema: 'Device', required: ['id', 'name', 'platform'], properties: [
    new OA\Property(property: 'id', type: 'string', format: 'uuid', example: '6f1c2a34-9b7e-4d51-8a0e-2f4d5c6b7a89'),
    new OA\Property(property: 'name', type: 'string', example: 'Pixel 8'),
    new OA\Property(property: 'platform', type: 'string', enum: ['android', 'ios']),
])]
abstract class Controller
{
    //
}
