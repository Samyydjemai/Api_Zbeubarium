<?php
declare(strict_types=1);

namespace App\Application\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Psr\Http\Server\MiddlewareInterface;

class JwtMiddleware implements MiddlewareInterface
{
    private string $jwt_secret;

    public function __construct(string $jwt_secret)
    {
        $this->jwt_secret = $jwt_secret;
    }

    public function process(Request $request, RequestHandler $handler): Response
    {
        // Laisse passer les pré-requêtes CORS
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            return $handler->handle($request);
        }

        $authHeader = $request->getHeaderLine('Authorization');
        if (!$authHeader || !preg_match('/^Bearer\s+(\S+)$/i', $authHeader, $m)) {
            $resp = new \Slim\Psr7\Response();
            $resp->getBody()->write(json_encode(['error' => 'Token manquant']));
            return $resp->withHeader('Content-Type','application/json')->withStatus(401);
        }

        try {
            $token = $m[1];
            // Décodage avec la clé secrète
            $decoded = JWT::decode($token, new Key($this->jwt_secret, 'HS256'));

            // (Optionnel) injecter les infos dans la request
            // $request = $request->withAttribute('jwt', $decoded);

            return $handler->handle($request);
        } catch (\Throwable $e) {
            $resp = new \Slim\Psr7\Response();
            $resp->getBody()->write(json_encode([
                'error' => 'Token invalide'
                // 'detail' => $e->getMessage() // à activer seulement en dev
            ]));
            return $resp->withHeader('Content-Type','application/json')->withStatus(401);
        }
    }
}