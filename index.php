<?php
require_once __DIR__ . '/vendor/autoload.php';

use App\config\DataBase;
use Dotenv\Dotenv;
use App\Model\User;
use App\Controller\AuthController;
use App\ErrorHandler\ErrorHandler;
use App\middleware\AuthMiddleware;
use App\middleware\AuthorizationMiddleware;
use App\services\JwtService;
// INCIALIZAÇÃO DE ARQUIVOS DOTENV
header('Content-Type: application/json; charset=utf-8');

//MAPEAMENTO DE CAMINHO DAS ROTAS E METODO DE REQUSIÇÃO
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
//INCIALIZAÇÃO DE DEPENDENCIAS
$errorHandler = new ErrorHandler;
function jsonResponse(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data);
}


try {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->load();

    $connection = DataBase::connect();
    $userModel = new User($connection);
    $jwtService = new JwtService;
    $authMiddleware = new AuthMiddleware($jwtService);
    $authorizationMiddleware = new AuthorizationMiddleware;

    if ($method === 'GET' && $path === '/profile') {

        $payLoad = $authMiddleware->handle();
        $user = $userModel->findById((int)$payLoad->sub);
        if ($user == null) {
            throw new RuntimeException("Usuário não existe", 401);
        }
        jsonResponse($user);
    } elseif ($method === 'POST' && $path === '/login') {

        $userLogin = new AuthController($userModel, $jwtService);
        $dados = json_decode(file_get_contents('php://input'), true);
        if (!is_array($dados) || empty($dados['email']) || empty($dados['password'])) {
            jsonResponse([
                'success' => false,
                'message' => 'Dados de autenticação invalidos!'
            ], 400);
            exit;
        }
        $token = $userLogin->login($dados['email'], $dados['password']);
        jsonResponse([
            "success" => true,
            "token" => $token
        ], 200);
    } elseif ($method === 'GET' && $path === '/admin/dashboard/pagamentos') {

        $payLoad = $authMiddleware->handle();
        $user = $userModel->findById((int)$payLoad->sub);
        if ($user == null) {
            throw new RuntimeException("Usuário não existe", 401);
        }
        $authorizationMiddleware->handle($user, 'admin');
        jsonResponse([
            "success" => true,
            "message" => "Bem-vindo ao dashbord"
        ]);
    } else {
        jsonResponse([
            "success" => false,
            "message" => "Rota não encontrada."
        ], 404);
    }
} catch (Throwable $e) {
    $errorHandler->handle($e);
}
