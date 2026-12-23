<?php
session_start();
require_once('../../config/conexion.php');

if (!isset($_SESSION['user_id']) || strtoupper($_SESSION['nivel'] ?? '') !== 'ADMIN_GENERAL') {
    header("Location: ../../index.php?error=acceso_denegado");
    exit();
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: index.php?error=id_invalido");
    exit();
}

if ((int)$id === (int)$_SESSION['user_id']) {
    header("Location: index.php?error=no_autoeliminar");
    exit();
}

try {
    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: index.php?msg=eliminado");
    exit();
} catch (PDOException $e) {
    header("Location: index.php?error=bd");
    exit();
}
