<?php

namespace App\ErrorHandler;

use PDOException;
use RuntimeException;
use Throwable;

class ErrorHandler
{

    public function handle(Throwable $e)
    {
        if ($e instanceof PDOException) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Erro no banco de dados!"
            ]);
        } elseif ($e instanceof RuntimeException && $e->getCode() === 401) {
            http_response_code(401);
            echo json_encode([
                "succes" => false,
                "message" => "Erro de autenticação"
            ]);
        }elseif($e instanceof RuntimeException && $e->getCode() === 403){
            http_response_code(403);
            echo json_encode([
                "success"=>false,
                "message"=>"Erro de permissão"
            ]);
        }else{
            http_response_code(500);
            error_log($e->getMessage());
            echo json_encode([
                "succes"=> false,
                "message"=>"Erro Interno no servidor!"
            ]);
        }
    }
}
