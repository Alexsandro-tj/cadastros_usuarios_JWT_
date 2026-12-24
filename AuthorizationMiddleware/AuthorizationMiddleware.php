<?php

namespace App\middleware;

use RuntimeException;

class AuthorizationMiddleware
{
    public function handle(array $user,  string $role): void
    {
        if(!isset($user['role'])){
            throw new RuntimeException("Acesso negado!", 403);
        }
        if ($user['role'] !== $role ) {
            throw new RuntimeException("Acesso negado!", 403);
        }
    }
}
