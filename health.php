<?php
// FinControl — Health Check
// GET /api/health.php
// Verifica que el API y la base de datos están funcionando

require_once 'config.php';

$status = ['api' => 'ok', 'db' => 'error', 'php' => PHP_VERSION, 'time' => date('Y-m-d H:i:s')];

try {
    $db = getDB();
    $db->query('SELECT 1');
    $status['db'] = 'ok';

    // Contar registros
    $status['registros'] = [
        'sesiones_activas' => $db->query('SELECT COUNT(*) FROM sesiones WHERE expira_en > NOW()')->fetchColumn(),
        'tiene_datos'      => (bool)$db->query('SELECT COUNT(*) FROM datos WHERE usuario = "__system__"')->fetchColumn(),
    ];
} catch (Exception $e) {
    $status['db_error'] = $e->getMessage();
}

$todo_ok = $status['api'] === 'ok' && $status['db'] === 'ok';
http_response_code($todo_ok ? 200 : 500);
echo json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
