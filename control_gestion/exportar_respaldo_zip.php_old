<?php
session_start();
if (!isset($_SESSION['usuario']) || ($_SESSION['rol'] ?? '') !== 'ADMIN') {
    http_response_code(403);
    exit('Acceso denegado.');
}

if (!class_exists('ZipArchive')) {
    exit('La extensión ZipArchive de PHP no está habilitada en el servidor.');
}

$host = '127.0.0.1'; $db = 'ssc_control_gestion'; $user = 'root'; $pass = 'jmhl2474';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $sql = "SELECT
                cg.id_registro,
                cg.numero_oficio,
                cg.dias_termino,
                cg.fecha_oficio,
                cg.fecha_recepcion,
                cg.titular,
                cg.cargo,
                cg.id_usuario_asignado,
                u.nombre_completo AS responsable,
                cg.asunto,
                cg.id_turnado_por,
                ca.nombre_area AS area_turnado,
                cg.accion_papeleta,
                cg.prioridad,
                cg.observaciones_conclusion,
                cg.pdf_soporte,
                cg.pdf_conclusion,
                CASE WHEN cg.pdf_conclusion IS NOT NULL AND cg.pdf_conclusion != '' THEN 'CONCLUIDO' ELSE 'PENDIENTE' END AS estatus_calculado
            FROM control_gestion cg
            LEFT JOIN usuarios u ON cg.id_usuario_asignado = u.id_usuario
            LEFT JOIN catalogo_areas ca ON cg.id_turnado_por = ca.id_area
            ORDER BY cg.id_registro ASC";

    $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    $tmpDir = sys_get_temp_dir();
    $csvPath = tempnam($tmpDir, 'ssc_csv_');
    $zipPath = tempnam($tmpDir, 'ssc_zip_') . '.zip';

    $fp = fopen($csvPath, 'w');
    // BOM para que Excel abra acentos y ñ correctamente
    fwrite($fp, "\xEF\xBB\xBF");

    $headers = [
        'id_registro', 'numero_oficio', 'dias_termino', 'fecha_oficio', 'fecha_recepcion',
        'titular', 'cargo', 'id_usuario_asignado', 'responsable', 'asunto',
        'id_turnado_por', 'area_turnado', 'accion_papeleta', 'prioridad',
        'estatus_calculado', 'observaciones_conclusion', 'pdf_soporte', 'pdf_conclusion'
    ];
    fputcsv($fp, $headers);

    $basePdfDir = __DIR__ . '/uploads/oficios/';
    $pdfsAgregados = [];

    foreach ($rows as $r) {
        fputcsv($fp, [
            $r['id_registro'], $r['numero_oficio'], $r['dias_termino'],
            $r['fecha_oficio'], $r['fecha_recepcion'], $r['titular'], $r['cargo'],
            $r['id_usuario_asignado'], $r['responsable'], $r['asunto'],
            $r['id_turnado_por'], $r['area_turnado'], $r['accion_papeleta'],
            $r['prioridad'], $r['estatus_calculado'], $r['observaciones_conclusion'],
            $r['pdf_soporte'], $r['pdf_conclusion']
        ]);

        foreach (['pdf_soporte', 'pdf_conclusion'] as $col) {
            $nombreArchivo = basename((string)($r[$col] ?? ''));
            if ($nombreArchivo !== '' && !isset($pdfsAgregados[$nombreArchivo])) {
                $rutaReal = $basePdfDir . $nombreArchivo;
                if (is_file($rutaReal)) {
                    $pdfsAgregados[$nombreArchivo] = $rutaReal;
                }
            }
        }
    }
    fclose($fp);

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        @unlink($csvPath);
        exit('No se pudo crear el archivo ZIP.');
    }

    $zip->addFile($csvPath, 'respaldo_control_gestion_detallado.csv');
    foreach ($pdfsAgregados as $nombreArchivo => $rutaReal) {
        $zip->addFile($rutaReal, 'oficios/' . $nombreArchivo);
    }
    $zip->close();

    $nombreDescarga = 'respaldo_ssc_completo_' . date('Y-m-d_H-i-s') . '.zip';
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $nombreDescarga . '"');
    header('Content-Length: ' . filesize($zipPath));
    readfile($zipPath);

    @unlink($csvPath);
    @unlink($zipPath);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Error al generar respaldo ZIP: ' . $e->getMessage();
}
