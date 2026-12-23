<?php

namespace App\middleware;

use App\services\JwtService;
use DomainException;
use Firebase\JWT\JWTExceptionWithPayloadInterface;
use InvalidArgumentException;
use RuntimeException;
use stdClass;
use UnexpectedValueException;

class AuthMiddleware
{
    public JwtService $jwt_service;

    public function __construct(JwtService $jwt_service)
    {
        $this->jwt_service = $jwt_service;
    }
    public function handle(): stdClass
    {
        $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
        if ($authorization === null || !str_starts_with($authorization, 'Bearer ')) {
            throw new RuntimeException("Não Autorizado", 401);
        } else {

            $token = substr($authorization, 7);
            if ($token === '') {
                throw new RuntimeException('Token não informado', 401);
            }
            try {
                return $this->jwt_service->validateToken($token);
            } catch (JWTExceptionWithPayloadInterface | UnexpectedValueException | DomainException | InvalidArgumentException $e) {
                throw new RuntimeException('Token Invalido ou expirado.', 401, $e);
            }
        }
    }
}
