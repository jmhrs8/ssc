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

    $tmpDir  = sys_get_temp_dir();
    $csvPath = tempnam($tmpDir, 'ssc_csv_');
    $zipPath = tempnam($tmpDir, 'ssc_zip_') . '.zip';

    $basePdfDir    = __DIR__ . '/uploads/oficios/';
    $pdfsAgregados = [];

    foreach ($rows as $r) {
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

    $formulaHipervinculo = static function (string $archivo, array $disponibles): string {
        if ($archivo === '' || !isset($disponibles[$archivo])) {
            return '';
        }
        $rutaRelativa = 'oficios/' . $archivo;
        $rutaEscapada = str_replace('"', '""', $rutaRelativa);
        return '=HIPERVINCULO("' . $rutaEscapada . '")';
    };

    $delimiter = ';';
    $fp = fopen($csvPath, 'w');
    fwrite($fp, "\xEF\xBB\xBF");
    fwrite($fp, "sep=" . $delimiter . "\r\n");

    $headers = [
        'id_registro', 'numero_oficio', 'dias_termino', 'fecha_oficio', 'fecha_recepcion',
        'titular', 'cargo', 'id_usuario_asignado', 'responsable', 'asunto',
        'id_turnado_por', 'area_turnado', 'accion_papeleta', 'prioridad',
        'estatus_calculado', 'observaciones_conclusion',
        'pdf_soporte', 'liga_pdf_soporte',
        'pdf_conclusion', 'liga_pdf_conclusion'
    ];
    fputcsv($fp, $headers, $delimiter);

    $htmlRows = '';
    foreach ($rows as $r) {
        $pdfSop  = basename((string)($r['pdf_soporte'] ?? ''));
        $pdfConc = basename((string)($r['pdf_conclusion'] ?? ''));

        $ligaSop  = $formulaHipervinculo($pdfSop, $pdfsAgregados);
        $ligaConc = $formulaHipervinculo($pdfConc, $pdfsAgregados);

        fputcsv($fp, [
            $r['id_registro'], $r['numero_oficio'], $r['dias_termino'],
            $r['fecha_oficio'], $r['fecha_recepcion'], $r['titular'], $r['cargo'],
            $r['id_usuario_asignado'], $r['responsable'], $r['asunto'],
            $r['id_turnado_por'], $r['area_turnado'], $r['accion_papeleta'],
            $r['prioridad'], $r['estatus_calculado'], $r['observaciones_conclusion'],
            $pdfSop, $ligaSop,
            $pdfConc, $ligaConc
        ], $delimiter);

        $linkSopHtml = ($pdfSop !== '' && isset($pdfsAgregados[$pdfSop]))
            ? '<a href="oficios/' . htmlspecialchars($pdfSop, ENT_QUOTES, 'UTF-8') . '" target="_blank">Ver origen</a>'
            : '-';
        $linkConcHtml = ($pdfConc !== '' && isset($pdfsAgregados[$pdfConc]))
            ? '<a href="oficios/' . htmlspecialchars($pdfConc, ENT_QUOTES, 'UTF-8') . '" target="_blank">Ver conclusion</a>'
            : '-';

        $htmlRows .= '<tr>'
            . '<td>' . htmlspecialchars((string)$r['id_registro'], ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . htmlspecialchars((string)$r['numero_oficio'], ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . htmlspecialchars((string)$r['estatus_calculado'], ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . htmlspecialchars((string)$r['observaciones_conclusion'], ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td>' . $linkSopHtml . '</td>'
            . '<td>' . $linkConcHtml . '</td>'
            . '</tr>';
    }
    fclose($fp);

    $htmlIndex = '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Indice de Respaldo SSC</title>'
        . '<style>body{font-family:Segoe UI,Arial,sans-serif;font-size:13px;margin:20px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:6px 8px;text-align:left}th{background:#861532;color:#fff}</style></head><body>'
        . '<h3>Respaldo SSC - Acceso directo a oficios</h3>'
        . '<table><thead><tr><th>Folio</th><th>Oficio</th><th>Estatus</th><th>Conclusion</th><th>Origen</th><th>Conclusion PDF</th></tr></thead><tbody>'
        . $htmlRows . '</tbody></table></body></html>';

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        @unlink($csvPath);
        exit('No se pudo crear el archivo ZIP.');
    }

    $zip->addFile($csvPath, 'respaldo_control_gestion_detallado.csv');
    $zip->addFromString('indice_oficios.html', $htmlIndex);
    foreach ($pdfsAgregados as $nombreArchivo => $rutaReal) {
        $zip->addFile($rutaReal, 'oficios/' . $nombreArchivo);
    }
    $zip->close();

    $fechaNombre    = date('Y-m-d_H-i-s');
    $nombreDescarga = 'respaldo_ssc_completo_' . $fechaNombre . '.zip';
    $nombreAscii    = preg_replace('/[^A-Za-z0-9._-]/', '_', $nombreDescarga);

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $nombreAscii . '"; filename*=UTF-8\'\'' . rawurlencode($nombreDescarga));
    header('Content-Length: ' . filesize($zipPath));
    readfile($zipPath);

    @unlink($csvPath);
    @unlink($zipPath);
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Error al generar respaldo ZIP: ' . $e->getMessage();
}
