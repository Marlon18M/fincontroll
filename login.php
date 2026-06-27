<?php
// FinControl — API Login
// POST /api/login.php
// Body: { "usuario": "admin", "clave": "admin123" }

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método no permitido'], 405);
}

$body = json_decode(file_get_contents('php://input'), true);
$usuario = trim($body['usuario'] ?? '');
$clave   = trim($body['clave'] ?? '');

if (!$usuario || !$clave) {
    jsonResponse(['error' => 'Usuario y clave requeridos'], 400);
}

$db = getDB();

// Primero buscar en datos del admin (credenciales guardadas en el JSON)
$stmt = $db->prepare('SELECT datos_json FROM datos WHERE usuario = ?');
$stmt->execute(['__system__']);
$sys = $stmt->fetch();

$esAdmin = false;
$grupoId = null;
$perms   = [];
$nombre  = '';

if ($sys) {
    $sysData = json_decode($sys['datos_json'], true);
    $creds   = $sysData['creds'] ?? ['user' => 'admin', 'pass' => 'admin123'];

    if ($usuario === $creds['user'] && $clave === $creds['pass']) {
        $esAdmin = true;
        $nombre  = $usuario;
    } else {
        // Buscar en sub-usuarios
        $subUsers = $sysData['subUsers'] ?? [];
        $found = null;
        foreach ($subUsers as $su) {
            if ($su['user'] === $usuario && $su['pass'] === $clave && ($su['activo'] ?? true)) {
                $found = $su;
                break;
            }
        }
        if (!$found) {
            // Log intento fallido
            $db->prepare('INSERT INTO logs (usuario, accion, ip) VALUES (?, ?, ?)')
               ->execute([$usuario, 'login_fallido', $_SERVER['REMOTE_ADDR'] ?? '']);
            jsonResponse(['error' => 'Usuario o contraseña incorrectos'], 401);
        }
        $grupoId = $found['grupoId'] ?? null;
        $perms   = $found['perms'] ?? [];
        $nombre  = $found['nombre'] ?? $usuario;
    }
} else {
    // Primera vez, sin datos en BD — solo admin por defecto
    if ($usuario === 'admin' && $clave === 'admin123') {
        $esAdmin = true;
        $nombre  = 'admin';
        // Crear registro inicial
        $db->prepare('INSERT INTO datos (usuario, datos_json) VALUES (?, ?)')
           ->execute(['__system__', json_encode([
               'clientes'  => [],
               'grupos'    => [],
               'prestamos' => [],
               'pagos'     => [],
               'facturas'  => [],
               'config'    => [],
               'subUsers'  => [],
               'creds'     => ['user' => 'admin', 'pass' => 'admin123']
           ])]);
    } else {
        jsonResponse(['error' => 'Usuario o contraseña incorrectos'], 401);
    }
}

// Crear token de sesión
$token   = generateToken();
$expira  = date('Y-m-d H:i:s', strtotime('+' . SESSION_HOURS . ' hours'));

$db->prepare('INSERT INTO sesiones (token, usuario, es_admin, grupo_id, perms_json, expira_en) VALUES (?, ?, ?, ?, ?, ?)')
   ->execute([$token, $usuario, $esAdmin ? 1 : 0, $grupoId, json_encode($perms), $expira]);

// Log acceso
$db->prepare('INSERT INTO logs (usuario, accion, ip) VALUES (?, ?, ?)')
   ->execute([$usuario, 'login_ok', $_SERVER['REMOTE_ADDR'] ?? '']);

jsonResponse([
    'ok'      => true,
    'token'   => $token,
    'usuario' => $usuario,
    'nombre'  => $nombre,
    'esAdmin' => $esAdmin,
    'grupoId' => $grupoId,
    'perms'   => $perms,
    'expira'  => $expira
]);
