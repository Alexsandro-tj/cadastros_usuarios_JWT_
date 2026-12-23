<?php
require_once __DIR__ . '/vendor/autoload.php';

use App\config\DataBase;
use Dotenv\Dotenv;
use App\Model\User;
use App\Controller\AuthController;
use App\middleware\AuthMiddleware;
use App\services\JwtService;

$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();
header('Content-Type: application/json; charset=utf-8');


$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && $path === '/profile') {
    // Validar JWT pelo Middleware
    // Recuperar o sub
    // Buscar usuário pelo ID
    // Retornar os dados em JSON
    try {

        $connection = DataBase::connect();
        $userModel = new User($connection);
        $jwtService = new JwtService;
        $authMiddleware = new AuthMiddleware($jwtService);

        $payLoad = $authMiddleware->handle();
        $user = $userModel->findById($payLoad->sub);
        echo json_encode($user);
    } catch (PDOException $e) {
        http_response_code(500);
        error_log($e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erro interno banco da dados' . $e->getMessage()
        ]);
    } catch (RuntimeException $e) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    } catch (Throwable $e) {
        http_response_code(500);
        error_log($e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erro interno no servidor'
        ]);
    }
} elseif ($method === 'POST' && $path === '/login') {
    try {
        $connection = DataBase::connect();
        $userModel = new User($connection);
        $jwtService = new JwtService;
        $authMiddleware = new AuthMiddleware($jwtService);

        $userLogin = new AuthController($userModel, $jwtService);
        $dados = json_decode(file_get_contents('php://input'), true);
        if (!is_array($dados) || empty($dados['email']) || empty($dados['password'])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Dados autenticados invalidos!'
            ]);
            exit;
        } else {

            $token = $userLogin->login($dados['email'], $dados['password']);
            $_SERVER['HTTP_AUTHORIZATION'] = $token;
            /* 
            $payLoad = $authMiddleware->handle();
            $user_id = (int) $userModel->findById($payLoad->sub);
            echo json_encode($user_id); */
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'token' => $token
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        error_log($e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erro interno banco da dados'
        ]);
    } catch (RuntimeException $e) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    } catch (Throwable $e) {
        http_response_code(500);
        error_log($e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Erro interno no servidor'
        ]);
    }
} else {

    echo "Página não encontrada";
    http_response_code(404);
}
