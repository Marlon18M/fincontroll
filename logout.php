<?php
// FinControl — API Logout
// POST /api/logout.php

require_once 'config.php';

$token = getTokenFromRequest();
if ($token) {
    $db = getDB();
    $db->prepare('DELETE FROM sesiones WHERE token = ?')->execute([$token]);
    // Limpiar sesiones expiradas también
    $db->exec('DELETE FROM sesiones WHERE expira_en < NOW()');
}

jsonResponse(['ok' => true]);
