<?php
declare(strict_types=1);

use Firebase\JWT\JWT;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use App\Application\Middleware\JwtMiddleware;

require __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../Infrastructure/DAO/CapteurDAO.php';
require_once __DIR__ . '/../Infrastructure/DAO/MesureDAO.php';
require_once __DIR__ . '/../Infrastructure/DAO/ETATPompeDAO.php';
require_once __DIR__ . '/../Infrastructure/DAO/ETATLumiereDAO.php';
require_once __DIR__ . '/../Infrastructure/DAO/loginDAO.php';
require_once __DIR__ . '/../Infrastructure/DAO/FavorisDAO.php';

return function (App $app) {

    // ======================
    // Connexion PDO
    // ======================
    require __DIR__ . '/../../app/db.php';
    $capteurDAO = new CapteurDAO($pdo);
    $mesureDAO  = new MesureDAO($pdo);
    $pompeDAO   = new ETATPOMPEDAO($pdo);
    $lumiereDAO = new ETATLumiereDAO($pdo);
    $loginDAO   = new LoginDAO($pdo);
    $favorisDAO = new FavorisDAO($pdo);

    // ======================
    // Clé JWT
    // ======================
    $envSecret = getenv('JWT_SECRET');
    $jwtSecret = (string)($envSecret !== false && $envSecret !== ''
        ? $envSecret
        : ($_ENV['JWT_SECRET'] ?? 'change_me_super_secret'));

    $jwtMiddleware = new JwtMiddleware($jwtSecret);

    // ======================
    // Auth: POST /login
    // ======================
    $app->post('/login', function (Request $request, Response $response) use ($jwtSecret) {
        $data = (array)$request->getParsedBody();
        $username = trim($data['username'] ?? '');
        $password = trim($data['password'] ?? '');

        // Authentification simple avec credentials en dur (pour l'API)
        // Cette route ne touche PAS à la table login
        $ok = ($username === 'admin' && $password === 'admin')
            || ($username === 'samy' && $password === '785');

        if (!$ok) {
            $response->getBody()->write(json_encode(['error' => 'Identifiants invalides']));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }

        $now = time();
        $payload = [
            'iat' => $now,
            'exp' => $now + 3600,
            'data' => ['username' => $username]
        ];
        $token = JWT::encode($payload, $jwtSecret, 'HS256');

        $response->getBody()->write(json_encode(['token' => $token]));
        return $response->withHeader('Content-Type', 'application/json');
    });

    // ======================
    // GET /protected (test JWT)
    // ======================
    $app->get('/protected', function (Request $request, Response $response) {
        $response->getBody()->write(json_encode(['message' => 'OK, accès autorisé']));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    // ======================
    // CAPTEURS (CRUD)
    // ======================
    $app->get('/getallcapteurs', function (Request $request, Response $response) use ($capteurDAO) {
        $params = $request->getQueryParams();
        if (isset($params['id'])) {
            $result = $capteurDAO->getById((int)$params['id']) ?: ["message" => "Capteur non trouvé"];
        } elseif (isset($params['type'])) {
            $result = $capteurDAO->getByType((string)$params['type']);
        } else {
            $result = $capteurDAO->getAll();
        }
        $response->getBody()->write(json_encode($result, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->post('/addcapteur', function (Request $request, Response $response) use ($capteurDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['nom']) && !empty($data['type'])) {
            $ok = $capteurDAO->insert((string)$data['nom'], (string)$data['type'], $data['emplacement'] ?? null);
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'Nom et type requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->put('/modifiercapteur', function (Request $request, Response $response) use ($capteurDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['id']) && !empty($data['nom']) && !empty($data['type'])) {
            $ok = $capteurDAO->update((int)$data['id'], (string)$data['nom'], (string)$data['type'], $data['emplacement'] ?? null);
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'ID, nom et type requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->delete('/deletecapteur', function (Request $request, Response $response) use ($capteurDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['id'])) {
            $ok = $capteurDAO->delete((int)$data['id']);
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'ID requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    // ======================
    // MESURES (CRUD)
    // ======================
    $app->get('/getallmesures', function (Request $request, Response $response) use ($mesureDAO) {
        $params = $request->getQueryParams();
        if (isset($params['capteur'])) {
            $result = $mesureDAO->getByCapteur((int)$params['capteur']);
        } else {
            $result = $mesureDAO->getAll();
        }
        $response->getBody()->write(json_encode($result, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->post('/addmesure', function (Request $request, Response $response) use ($mesureDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['id_capteur']) && !empty($data['date_heure'])) {
            $ok = $mesureDAO->insert(
                (int)$data['id_capteur'],
                (string)$data['date_heure'],
                isset($data['valeur']) ? (float)$data['valeur'] : null
            );
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'id_capteur et date_heure requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->put('/modifiermesure', function (Request $request, Response $response) use ($mesureDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['id']) && !empty($data['id_capteur']) && !empty($data['date_heure'])) {
            $ok = $mesureDAO->update(
                (int)$data['id'],
                (int)$data['id_capteur'],
                (string)$data['date_heure'],
                (float)$data['valeur']
            );
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'Champs requis manquants'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->delete('/deletemesure', function (Request $request, Response $response) use ($mesureDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['id'])) {
            $ok = $mesureDAO->delete((int)$data['id']);
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'ID requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    // ======================
    // ETAT Pompe / Lumière
    // ======================
    $app->get('/etatpompe', function (Request $request, Response $response) use ($pompeDAO) {
        $etat = $pompeDAO->getEtatPompe();
        $response->getBody()->write(json_encode($etat, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->get('/etatlumiere', function (Request $request, Response $response) use ($lumiereDAO) {
        $etat = $lumiereDAO->getEtatLumiere();
        $response->getBody()->write(json_encode($etat, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    // ======================
    // LOGIN (CRUD)
    // ======================
    $app->get('/getalllogin', function ($request, $response) use ($loginDAO) {
        $params = $request->getQueryParams();
        if (isset($params['id_user'])) {
            $result = $loginDAO->getById((int)$params['id_user']) ?: ["message" => "Utilisateur non trouvé"];
        } else {
            $result = $loginDAO->getAll();
        }
        $response->getBody()->write(json_encode($result, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->post('/addlogin', function ($request, $response) use ($loginDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['username']) && !empty($data['password']) && !empty($data['email'])) {
            $ok = $loginDAO->insert(
                (string)$data['username'],
                (string)$data['password'],
                (string)$data['email']
            );
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'username, password et email requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->put('/modifierlogin', function ($request, $response) use ($loginDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['id_user']) && !empty($data['username']) && !empty($data['password']) && !empty($data['email'])) {
            $ok = $loginDAO->update(
                (int)$data['id_user'],
                (string)$data['username'],
                (string)$data['password'],
                (string)$data['email']
            );
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'id_user, username, password et email requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->delete('/deletelogin', function ($request, $response) use ($loginDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['id_user'])) {
            $ok = $loginDAO->delete((int)$data['id_user']);
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'id_user requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    // ======================
    // FAVORIS (CRUD)
    // ======================
    $app->get('/getfavbyuserid', function ($request, $response) use ($favorisDAO) {
        $params = $request->getQueryParams();
        if (isset($params['id_user'])) {
            $result = $favorisDAO->getByUserId((int)$params['id_user']);
        } else {
            $result = ['error' => 'id_user requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($result, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->post('/addfavoris', function ($request, $response) use ($favorisDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['id_user']) && !empty($data['nom_plante'])) {
            $ok = $favorisDAO->insert(
                (int)$data['id_user'],
                (string)$data['nom_plante'],
                $data['description'] ?? null,
                $data['image_url'] ?? null
            );
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'id_user et nom_plante requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->put('/modifierfavoris', function ($request, $response) use ($favorisDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['id_favori']) && !empty($data['id_user']) && !empty($data['nom_plante'])) {
            $ok = $favorisDAO->update(
                (int)$data['id_favori'],
                (int)$data['id_user'],
                (string)$data['nom_plante'],
                $data['description'] ?? null,
                $data['image_url'] ?? null
            );
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'id_favori, id_user et nom_plante requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);

    $app->delete('/deletefavoris', function ($request, $response) use ($favorisDAO) {
        $data = (array)json_decode((string)$request->getBody(), true);
        if (!empty($data['id_favori'])) {
            $ok = $favorisDAO->delete((int)$data['id_favori']);
            $payload = ['success' => $ok];
        } else {
            $payload = ['error' => 'id_favori requis'];
            $response = $response->withStatus(400);
        }
        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    })->add($jwtMiddleware);
};
