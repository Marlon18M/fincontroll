<?php
// FinControl — Configuración de base de datos
// ⚠️  EDITA ESTOS VALORES CON TUS DATOS DE HOSTINGER

define('DB_HOST', 'localhost');          // Siempre localhost en Hostinger
define('DB_NAME', 'u123456_fincontrol'); // Tu usuario Hostinger + _fincontrol
define('DB_USER', 'u123456_fincontrol'); // Mismo que el nombre de BD
define('DB_PASS', 'TU_CLAVE_AQUI');     // La clave que pusiste al crear la BD

define('API_SECRET', 'cambia_esta_clave_secreta_larga_2024'); // Clave para tokens JWT

// Tiempo de sesión en horas
define('SESSION_HOURS', 24);

// CORS - pon tu dominio real aquí
define('ALLOWED_ORIGIN', '*'); // O pon: 'https://tudominio.com'

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Error de conexión a base de datos']));
        }
    }
    return $pdo;
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function generateToken() {
    return bin2hex(random_bytes(32));
}

function getTokenFromRequest() {
    $headers = getallheaders();
    $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    if (preg_match('/Bearer\s+(.+)/i', $auth, $m)) {
        return trim($m[1]);
    }
    return null;
}

function validateSession() {
    $token = getTokenFromRequest();
    if (!$token) {
        jsonResponse(['error' => 'No autenticado'], 401);
    }
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM sesiones WHERE token = ? AND expira_en > NOW()');
    $stmt->execute([$token]);
    $session = $stmt->fetch();
    if (!$session) {
        jsonResponse(['error' => 'Sesión expirada o inválida'], 401);
    }
    return $session;
}

// Headers CORS
header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
