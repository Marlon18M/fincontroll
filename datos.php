<?php
// FinControl — API Datos (cargar y guardar)
// GET  /api/datos.php  → carga datos
// POST /api/datos.php  → guarda datos

require_once 'config.php';

$session = validateSession();
$usuario = $session['usuario'];
$esAdmin = (bool)$session['es_admin'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // ── CARGAR DATOS ──────────────────────────────
    $db   = getDB();
    $stmt = $db->prepare('SELECT datos_json, actualizado_en FROM datos WHERE usuario = ?');
    $stmt->execute(['__system__']);
    $row  = $stmt->fetch();

    if (!$row) {
        jsonResponse(['datos' => null, 'actualizado_en' => null]);
    }

    $datos = json_decode($row['datos_json'], true);

    // Si es sub-usuario, filtrar solo datos de su grupo
    if (!$esAdmin) {
        $grupoId = $session['grupo_id'];
        $perms   = json_decode($session['perms_json'] ?? '{}', true);

        if (!($perms['ver'] ?? false)) {
            jsonResponse(['error' => 'Sin permiso para ver datos'], 403);
        }

        // Filtrar clientes del grupo
        $datos['clientes'] = array_values(array_filter(
            $datos['clientes'] ?? [],
            fn($c) => ($c['grupoId'] ?? null) === $grupoId
        ));
        // IDs de clientes del grupo
        $clienteIds = array_column($datos['clientes'], 'id');

        // Filtrar préstamos del grupo
        $datos['prestamos'] = array_values(array_filter(
            $datos['prestamos'] ?? [],
            fn($p) => ($p['grupoId'] ?? null) === $grupoId || in_array($p['clienteId'] ?? '', $clienteIds)
        ));
        $prestamoIds = array_column($datos['prestamos'], 'id');

        // Filtrar pagos de esos préstamos
        $datos['pagos'] = array_values(array_filter(
            $datos['pagos'] ?? [],
            fn($pg) => in_array($pg['prestamoId'] ?? '', $prestamoIds)
        ));

        // Facturas solo si tiene permiso
        if ($perms['facturas'] ?? false) {
            $datos['facturas'] = array_values(array_filter(
                $datos['facturas'] ?? [],
                fn($f) => in_array($f['prestamoId'] ?? '', $prestamoIds)
            ));
        } else {
            $datos['facturas'] = [];
        }

        // Solo ver su grupo
        $datos['grupos'] = array_values(array_filter(
            $datos['grupos'] ?? [],
            fn($g) => $g['id'] === $grupoId
        ));

        // Nunca sub-usuarios ni config completa
        unset($datos['subUsers'], $datos['creds']);
        $datos['config'] = [
            'nombre'   => $datos['config']['nombre'] ?? '',
            'invname'  => $datos['config']['invname'] ?? 'FinControl',
            'moneda'   => $datos['config']['moneda'] ?? '$',
        ];
    } else {
        // Admin: quitar creds del payload por seguridad (están en BD)
        unset($datos['creds']);
    }

    jsonResponse([
        'datos'         => $datos,
        'actualizado_en'=> $row['actualizado_en']
    ]);

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ── GUARDAR DATOS ─────────────────────────────
    if (!$esAdmin) {
        // Sub-usuarios solo pueden guardar ciertas partes
        $grupoId = $session['grupo_id'];
        $perms   = json_decode($session['perms_json'] ?? '{}', true);
        $body    = json_decode(file_get_contents('php://input'), true);

        // Cargar datos actuales
        $db   = getDB();
        $stmt = $db->prepare('SELECT datos_json FROM datos WHERE usuario = ?');
        $stmt->execute(['__system__']);
        $row  = $stmt->fetch();
        $datosActuales = $row ? json_decode($row['datos_json'], true) : [];

        // Merge solo lo permitido
        if ($perms['pagar'] ?? false) {
            // Agregar/actualizar pagos de su grupo solamente
            $nuevosPagos = $body['pagos'] ?? [];
            $prestamoIds = array_column(
                array_filter($datosActuales['prestamos'] ?? [], fn($p)=>($p['grupoId']??null)===$grupoId),
                'id'
            );
            // Quitar pagos del grupo y poner los nuevos
            $datosActuales['pagos'] = array_values(array_filter(
                $datosActuales['pagos'] ?? [],
                fn($p) => !in_array($p['prestamoId'] ?? '', $prestamoIds)
            ));
            foreach ($nuevosPagos as $pg) {
                if (in_array($pg['prestamoId'] ?? '', $prestamoIds)) {
                    $datosActuales['pagos'][] = $pg;
                }
            }
            // Actualizar estados de préstamos del grupo
            foreach (($body['prestamos'] ?? []) as $np) {
                if (($np['grupoId'] ?? null) === $grupoId) {
                    foreach ($datosActuales['prestamos'] as &$ep) {
                        if ($ep['id'] === $np['id']) { $ep['estado'] = $np['estado']; break; }
                    }
                }
            }
        }
        if ($perms['facturas'] ?? false) {
            $prestamoIds = array_column(
                array_filter($datosActuales['prestamos'] ?? [], fn($p)=>($p['grupoId']??null)===$grupoId), 'id'
            );
            $datosActuales['facturas'] = array_values(array_filter(
                $datosActuales['facturas'] ?? [],
                fn($f) => !in_array($f['prestamoId'] ?? '', $prestamoIds)
            ));
            foreach (($body['facturas'] ?? []) as $f) {
                if (in_array($f['prestamoId'] ?? '', $prestamoIds)) {
                    $datosActuales['facturas'][] = $f;
                }
            }
        }
        if ($perms['clientes'] ?? false) {
            $nuevosClientes = array_filter($body['clientes'] ?? [], fn($c)=>($c['grupoId']??null)===$grupoId);
            $datosActuales['clientes'] = array_values(array_filter(
                $datosActuales['clientes'] ?? [],
                fn($c) => ($c['grupoId'] ?? null) !== $grupoId
            ));
            foreach ($nuevosClientes as $c) $datosActuales['clientes'][] = $c;
        }
        if ($perms['prestamos'] ?? false) {
            $nuevosPr = array_filter($body['prestamos'] ?? [], fn($p)=>($p['grupoId']??null)===$grupoId);
            $datosActuales['prestamos'] = array_values(array_filter(
                $datosActuales['prestamos'] ?? [],
                fn($p) => ($p['grupoId'] ?? null) !== $grupoId
            ));
            foreach ($nuevosPr as $p) $datosActuales['prestamos'][] = $p;
        }

        $db->prepare('UPDATE datos SET datos_json = ? WHERE usuario = ?')
           ->execute([json_encode($datosActuales, JSON_UNESCAPED_UNICODE), '__system__']);

        $db->prepare('INSERT INTO logs (usuario, accion, ip) VALUES (?, ?, ?)')
           ->execute([$usuario, 'save_partial', $_SERVER['REMOTE_ADDR'] ?? '']);

        jsonResponse(['ok' => true, 'parcial' => true]);
        return;
    }

    // Admin: guardar todo
    $body = json_decode(file_get_contents('php://input'), true);
    if (!$body || !isset($body['clientes'])) {
        jsonResponse(['error' => 'Datos inválidos'], 400);
    }

    // Preservar creds actuales de la BD, no sobreescribir con las del cliente
    $db   = getDB();
    $stmt = $db->prepare('SELECT datos_json FROM datos WHERE usuario = ?');
    $stmt->execute(['__system__']);
    $row  = $stmt->fetch();
    $actual = $row ? json_decode($row['datos_json'], true) : [];
    if (isset($body['creds'])) {
        $actual['creds'] = $body['creds']; // Actualizar creds si vienen
    }

    $guardar = array_merge($actual, $body);

    $stmt = $db->prepare('INSERT INTO datos (usuario, datos_json) VALUES (?, ?) ON DUPLICATE KEY UPDATE datos_json = ?');
    $json = json_encode($guardar, JSON_UNESCAPED_UNICODE);
    $stmt->execute(['__system__', $json, $json]);

    $db->prepare('INSERT INTO logs (usuario, accion, ip) VALUES (?, ?, ?)')
       ->execute([$usuario, 'save_full', $_SERVER['REMOTE_ADDR'] ?? '']);

    jsonResponse(['ok' => true]);

} else {
    jsonResponse(['error' => 'Método no permitido'], 405);
}
