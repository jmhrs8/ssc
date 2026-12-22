<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario']) || ($_SESSION['rol'] ?? '') !== 'ADMIN') {
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado.']);
    exit;
}

if (!isset($_FILES['archivo_zip']) || $_FILES['archivo_zip']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['status' => 'error', 'message' => 'No se recibió un archivo ZIP válido.']);
    exit;
}

if (!class_exists('ZipArchive')) {
    echo json_encode(['status' => 'error', 'message' => 'ZipArchive no está disponible en PHP.']);
    exit;
}

$host = '127.0.0.1'; $db = 'ssc_control_gestion'; $user = 'root'; $pass = 'jmhl2474';
$tmpExtract = sys_get_temp_dir() . '/ssc_restore_' . uniqid();

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $zip = new ZipArchive();
    if ($zip->open($_FILES['archivo_zip']['tmp_name']) !== true) {
        throw new RuntimeException('No se pudo abrir el ZIP.');
    }

    mkdir($tmpExtract, 0775, true);
    $zip->extractTo($tmpExtract);
    $zip->close();

    $csvFile = $tmpExtract . '/respaldo_control_gestion_detallado.csv';
    if (!is_file($csvFile)) {
        throw new RuntimeException('El ZIP no contiene respaldo_control_gestion_detallado.csv.');
    }

    $destPdfDir = __DIR__ . '/uploads/oficios/';
    if (!is_dir($destPdfDir)) {
        mkdir($destPdfDir, 0775, true);
    }

    $pdfsRestaurados = 0;
    $srcPdfDir = $tmpExtract . '/oficios/';
    if (is_dir($srcPdfDir)) {
        foreach (scandir($srcPdfDir) as $file) {
            if ($file === '.' || $file === '..') continue;
            $safe = basename($file);
            $src = $srcPdfDir . $safe;
            $dst = $destPdfDir . $safe;
            if (is_file($src) && !is_file($dst)) {
                if (copy($src, $dst)) {
                    $pdfsRestaurados++;
                }
            }
        }
    }

    $fp = fopen($csvFile, 'r');
    $header = fgetcsv($fp);
    if (!$header) {
        throw new RuntimeException('CSV vacío o corrupto.');
    }
    // Limpiar BOM del primer encabezado si existe
    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

    $insertados = 0;
    $actualizados = 0;

    $stmtExiste = $pdo->prepare("SELECT id_registro, observaciones_conclusion, pdf_soporte, pdf_conclusion FROM control_gestion WHERE id_registro = ? OR numero_oficio = ? LIMIT 1");
    $stmtUpdate = $pdo->prepare("UPDATE control_gestion SET
        observaciones_conclusion = COALESCE(NULLIF(observaciones_conclusion, ''), ?),
        pdf_soporte = COALESCE(NULLIF(pdf_soporte, ''), ?),
        pdf_conclusion = COALESCE(NULLIF(pdf_conclusion, ''), ?)
        WHERE id_registro = ?");
    $stmtInsert = $pdo->prepare("INSERT INTO control_gestion (
        id_registro, numero_oficio, dias_termino, fecha_oficio, fecha_recepcion,
        titular, cargo, id_usuario_asignado, asunto, id_turnado_por,
        accion_papeleta, prioridad, observaciones_conclusion, pdf_soporte, pdf_conclusion
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    while (($row = fgetcsv($fp)) !== false) {
        if (count($row) < count($header)) continue;
        $data = array_combine($header, $row);

        $idReg = (int)($data['id_registro'] ?? 0);
        $numOficio = trim((string)($data['numero_oficio'] ?? ''));
        if ($numOficio === '') continue;

        $obs = (string)($data['observaciones_conclusion'] ?? '');
        $pdfSop = basename((string)($data['pdf_soporte'] ?? ''));
        $pdfConc = basename((string)($data['pdf_conclusion'] ?? ''));

        $stmtExiste->execute([$idReg, $numOficio]);
        $existente = $stmtExiste->fetch(PDO::FETCH_ASSOC);

        if ($existente) {
            $stmtUpdate->execute([$obs, $pdfSop, $pdfConc, $existente['id_registro']]);
            $actualizados++;
        } else {
            $stmtInsert->execute([
                $idReg ?: null,
                $numOficio,
                (int)($data['dias_termino'] ?? 5),
                $data['fecha_oficio'] ?: date('Y-m-d'),
                $data['fecha_recepcion'] ?: date('Y-m-d'),
                (string)($data['titular'] ?? ''),
                (string)($data['cargo'] ?? ''),
                (int)($data['id_usuario_asignado'] ?? 0) ?: null,
                (string)($data['asunto'] ?? ''),
                (int)($data['id_turnado_por'] ?? 0) ?: null,
                (string)($data['accion_papeleta'] ?? 'PARA TRÁMITE'),
                (string)($data['prioridad'] ?? 'NORMAL'),
                $obs,
                $pdfSop,
                $pdfConc
            ]);
            $insertados++;
        }
    }
    fclose($fp);

    // Limpiar directorio temporal
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($tmpExtract, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) {
        $item->isDir() ? rmdir($item->getRealPath()) : unlink($item->getRealPath());
    }
    rmdir($tmpExtract);

    echo json_encode([
        'status' => 'success',
        'message' => 'Respaldo ZIP restaurado correctamente.',
        'insertados' => $insertados,
        'actualizados' => $actualizados,
        'pdfs_restaurados' => $pdfsRestaurados
    ]);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
