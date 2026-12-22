<?php
session_start();
require_once('config/conexion.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$stmt = $pdo->prepare("SELECT nivel, modulo_acceso FROM usuarios WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$usuario_actual = $stmt->fetch();

$es_admin = (strtoupper($usuario_actual['nivel']) === 'ADMIN_GENERAL');
$es_todos = (strtolower($usuario_actual['modulo_acceso']) === 'todos');

$modulos_permitidos = [];
if (!$es_admin && !$es_todos) {
    $modulos_permitidos = explode(',', strtolower($usuario_actual['modulo_acceso']));
}

function moduloActivado($nombreModulo, $isAdmin, $isTodos, $modulosPermitidos) {
    if ($isAdmin || $isTodos) return true;
    return in_array(strtolower($nombreModulo), $modulosPermitidos);
}

$archivo_fondo = "uploads/sistema/fondo_actual.jpg";
$fondo_url = file_exists($archivo_fondo) ? $archivo_fondo . "?v=" . filemtime($archivo_fondo) : "";

$archivo_foto_ing = "uploads/sistema/juan_hernandez.jpg";
$foto_ing_url = file_exists($archivo_foto_ing) ? $archivo_foto_ing . "?v=" . filemtime($archivo_foto_ing) : "https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/icons/person-badge.svg";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISTEMA DE ASEGURAMIENTO - SSC</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --ssc-dark: #1a1a1a; --ssc-red: #8b0000; }
        body { margin: 0; padding: 0; min-height: 100vh; font-family: 'Segoe UI', sans-serif; position: relative; display: flex; flex-direction: column; overflow-x: hidden; }
        body::before {
            content: ""; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            z-index: -2; background-image: url('<?php echo $fondo_url; ?>');
            background-size: cover; background-position: center; opacity: 0.2;
        }
        .main-content { flex: 1; position: relative; z-index: 1; }
        .navbar-custom { background-color: var(--ssc-dark); border-bottom: 3px solid var(--ssc-red); position: relative; z-index: 2; }
        .card-modulo {
            border: none; border-radius: 12px; background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px); transition: all 0.3s ease;
            text-decoration: none !important; color: #333;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            min-height: 200px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .card-modulo:hover { transform: translateY(-8px); background: #fff; color: var(--ssc-red); box-shadow: 0 12px 25px rgba(0,0,0,0.2); }
        .icon-circle {
            width: 70px; height: 70px; background: var(--ssc-dark); color: white; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; font-size: 2.2rem; margin-bottom: 12px;
        }
        .card-modulo:hover .icon-circle { background: var(--ssc-red); }
        .title-modulo { font-weight: bold; text-transform: uppercase; font-size: 0.95rem; text-align: center; }
        .bg-admin { border-top: 4px solid var(--ssc-red) !important; }

        .footer-creditos {
            background-color: rgba(26, 26, 26, 0.95);
            border-top: 3px solid var(--ssc-red);
            color: #ccc;
            font-size: 0.85rem;
            backdrop-filter: blur(10px);
            margin-top: auto;
            position: relative;
            z-index: 2;
        }
        .dev-avatar {
            width: 45px; height: 45px; object-fit: cover; border: 2px solid var(--ssc-red); background: #333;
        }

        /* CAPA ESTACIONAL AISLADA (NO BLOQUEA CLICS NI EDICIÓN) */
        #capa-temporada {
            position: fixed;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            overflow: hidden;
            contain: strict;
        }
        .particula-temporada {
            position: absolute;
            top: -40px;
            user-select: none;
            will-change: transform;
            animation: caerEscarcha linear infinite;
        }
        body.temporada-pausada .particula-temporada {
            animation-play-state: paused;
        }
        @media (prefers-reduced-motion: reduce) {
            .particula-temporada { animation: none; display: none; }
        }
        @keyframes caerEscarcha {
            0% {
                transform: translate3d(0, -40px, 0) rotate(0deg);
                opacity: 0.85;
            }
            100% {
                transform: translate3d(var(--deriva, 24px), 108vh, 0) rotate(320deg);
                opacity: 0.25;
            }
        }
        #panel-musica-temporada {
            position: fixed;
            bottom: 14px;
            right: 14px;
            z-index: 1050;
            background: rgba(26, 26, 26, 0.92);
            border: 1px solid var(--ssc-red);
            border-radius: 8px;
            padding: 6px 10px;
            color: #fff;
            font-size: 0.78rem;
            display: none;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.25);
        }
    </style>
</head>
<body>

<div id="capa-temporada" aria-hidden="true"></div>

<div id="panel-musica-temporada">
    <button type="button" id="btn-musica-navidad" class="btn btn-sm btn-outline-light py-0 px-2">
        <i class="bi bi-music-note-beamed me-1"></i>Música
    </button>
    <input type="range" id="slider-volumen-navidad" min="0" max="1" step="0.05" value="0.25" title="Volumen" style="width:72px; accent-color:#dc3545;">
    <span id="lbl-volumen-navidad" class="text-light">25%</span>
</div>

<header class="main-header">
    <nav class="navbar navbar-custom navbar-dark p-3">
        <div class="container-fluid">
            <span class="navbar-brand fw-bold">SISTEMA DE ASEGURAMIENTO</span>
            <div class="d-flex align-items-center">
                <span class="text-light me-3 small text-uppercase">
                    <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['nombre']); ?> (<?php echo strtoupper($usuario_actual['nivel']); ?>)
                </span>
                <a href="logout.php" class="btn btn-danger btn-sm">Salir</a>
            </div>
        </div>
    </nav>
</header>

<div class="container py-5 main-content">
    <?php if(isset($_GET['error']) && $_GET['error'] == 'sin_permiso'): ?>
        <div class="alert alert-danger text-center alert-dismissible fade show" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill"></i> ACCESO DENEGADO:</strong> No tienes permisos para ingresar a ese módulo.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row mb-5 text-center">
        <div class="col-12">
            <h1 class="fw-bold display-5">PANEL PRINCIPAL</h1>
            <p class="text-muted">Gestión de inventarios y recursos</p>
            <hr class="mx-auto" style="width: 60px; height: 3px; background: var(--ssc-red);">
        </div>
    </div>

    <div class="row g-4 justify-content-center">

        <!-- MÓDULO: SINIESTROS VEHICULARES -->
        <?php if (moduloActivado('siniestros', $es_admin, $es_todos, $modulos_permitidos)): ?>
        <div class="col-6 col-md-3">
            <a href="modulos/siniestros/index.php" class="card card-modulo">
                <div class="icon-circle"><i class="bi bi-car-front"></i></div>
                <span class="title-modulo">Vehículos Siniestrados</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- MÓDULO: ARMAMENTO -->
        <?php if (moduloActivado('armamento', $es_admin, $es_todos, $modulos_permitidos)): ?>
        <div class="col-6 col-md-3">
            <a href="modulos/armas/index.php" class="card card-modulo">
                <div class="icon-circle"><i class="bi bi-shield-shaded"></i></div>
                <span class="title-modulo">Armamento Semovientes y Radios</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- MÓDULO: PERSONAL (PADRÓN) -->
        <?php if (moduloActivado('personal', $es_admin, $es_todos, $modulos_permitidos)): ?>
        <div class="col-6 col-md-3">
            <a href="modulos/personal/index.php" class="card card-modulo">
                <div class="icon-circle"><i class="bi bi-person-vcard"></i></div>
                <span class="title-modulo">Padrón de Personal Asegurado</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- NUEVO MÓDULO: PERSONAL SINIESTRADO -->
        <?php if (moduloActivado('siniestros_personal', $es_admin, $es_todos, $modulos_permitidos)): ?>
        <div class="col-6 col-md-3">
            <a href="modulos/siniestros_personal/index.php" class="card card-modulo">
                <div class="icon-circle"><i class="bi bi-person-exclamation"></i></div>
                <span class="title-modulo">Personal Siniestrado</span>
            </a>
        </div>
        <?php endif; ?>

        <!-- ADMINISTRACIÓN (Solo para ADMIN_GENERAL) -->
        <?php if ($es_admin): ?>
        <div class="col-12 mt-5">
            <h5 class="text-muted text-uppercase mb-3"><i class="bi bi-gear-fill"></i> Administración de Sistema</h5>
        </div>

        <div class="col-6 col-md-4">
            <a href="modulos/usuarios/index.php" class="card card-modulo bg-admin">
                <div class="icon-circle" style="background: #444;"><i class="bi bi-people-fill"></i></div>
                <span class="title-modulo">Gestión de Usuarios</span>
                <small class="text-muted">Agregar y privilegios</small>
            </a>
        </div>

        <div class="col-6 col-md-4">
            <a href="config_visual.php" class="card card-modulo bg-admin">
                <div class="icon-circle" style="background: #444;"><i class="bi bi-palette-fill"></i></div>
                <span class="title-modulo">Configuración Visual</span>
                <small class="text-muted">Fondo y logo</small>
            </a>
        </div>

        <!-- CONFIGURACIÓN DE REPORTES AUTOMÁTICOS POR CORREO (CON ICONO DE MAIL) -->
        <div class="col-6 col-md-4">
            <a href="modulos/reportes_generales/configurar_correo_reportes.php" class="card card-modulo bg-admin">
                <div class="icon-circle" style="background: #444;"><i class="bi bi-envelope-at-fill"></i></div>
                <span class="title-modulo">Reportes por Correo</span>
                <small class="text-muted">Frecuencia y destinatarios</small>
            </a>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- FOOTER INSTITUCIONAL (Créditos conservados) -->
<footer class="footer-creditos py-3 mt-auto">
    <div class="container d-flex flex-column flex-md-row align-items-center justify-content-between text-center text-md-start">
        <div class="d-flex align-items-center mb-2 mb-md-0">
            <img src="<?php echo $foto_ing_url; ?>" alt="Ing. Juan Manuel" class="rounded-circle dev-avatar me-3 shadow-sm">
            <div>
                <span class="d-block text-white fw-bold">Diseño: Ing. Juan Manuel Hernández Lugo </span>
                <span class="text-muted small">Diseño & Arquitectura de Sistema</span>
            </div>
        </div>
        <div>
            <a href="mailto:jmhrs8@gmail.com" class="text-decoration-none text-light small btn btn-sm btn-outline-dark border-secondary px-3">
                <i class="bi bi-envelope-at-fill text-danger me-1"></i> jmhrs8@gmail.com
            </a>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function iniciarFondoEstacionalLigero() {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const ahora = new Date();
    const mes = ahora.getMonth() + 1;
    const dia = ahora.getDate();

    let config = null;
    if ((mes === 12 && dia >= 10) || (mes === 1 && dia <= 6)) {
        config = {
            iconos: ['❄️', '❅', '❆', '🎄', '🎅', '✨', '⭐'],
            tinteEscarcha: ['#0dcaf0', '#e0f7fa', '#ffffff'],
            musicaNavidad: true
        };
    } else if ((mes === 10 && dia >= 20) || (mes === 11 && dia <= 2)) {
        config = { iconos: ['🌼', '🏵️', '🕯️', '💀', '🍂'], musicaNavidad: false };
    } else if (mes === 9 && dia >= 12 && dia <= 20) {
        config = { iconos: ['🇲🇽', '🎇', '🎉', '🦅'], musicaNavidad: false };
    } else if (mes === 11 && dia >= 18 && dia <= 23) {
        config = { iconos: ['🇲🇽', '⭐', '🎖️', '🔥'], musicaNavidad: false };
    } else if (mes === 2 && dia >= 12 && dia <= 16) {
        config = { iconos: ['❤️', '💖', '✨', '🌹'], musicaNavidad: false };
    } else if (mes === 3 && dia >= 20 && dia <= 26) {
        config = { iconos: ['🌸', '🌷', '🦋', '☀️'], musicaNavidad: false };
    } else if (mes === 5 && dia >= 8 && dia <= 12) {
        config = { iconos: ['💐', '🌷', '✨', '❤️'], musicaNavidad: false };
    }

    if (!config) return;

    const capa = document.getElementById('capa-temporada');
    if (!capa) return;

    const cantidad = window.matchMedia('(max-width: 768px)').matches ? 10 : 18;
    const frag = document.createDocumentFragment();

    for (let i = 0; i < cantidad; i++) {
        const el = document.createElement('span');
        const icono = config.iconos[i % config.iconos.length];
        el.className = 'particula-temporada';
        el.textContent = icono;
        el.style.left = (Math.random() * 96) + 'vw';
        el.style.fontSize = (Math.random() * 10 + 13) + 'px';
        el.style.animationDuration = (Math.random() * 8 + 9) + 's';
        el.style.animationDelay = '-' + (Math.random() * 9) + 's';
        el.style.setProperty('--deriva', ((Math.random() * 80) - 40) + 'px');
        if (config.tinteEscarcha && ['❄️', '❅', '❆'].includes(icono)) {
            el.style.color = config.tinteEscarcha[i % config.tinteEscarcha.length];
        }
        frag.appendChild(el);
    }
    capa.appendChild(frag);

    document.addEventListener('visibilitychange', () => {
        document.body.classList.toggle('temporada-pausada', document.hidden);
    }, { passive: true });

    if (config.musicaNavidad) {
        const panel = document.getElementById('panel-musica-temporada');
        const btn = document.getElementById('btn-musica-navidad');
        const slider = document.getElementById('slider-volumen-navidad');
        const lbl = document.getElementById('lbl-volumen-navidad');
        if (!panel || !btn || !slider || !lbl) return;

        const audio = new Audio('uploads/audio/navidad.mp3');
        audio.loop = true;
        audio.preload = 'none';
        audio.volume = parseFloat(slider.value);
        let activa = false;

        panel.style.display = 'flex';
        btn.addEventListener('click', () => {
            if (!activa) {
                audio.play().then(() => {
                    activa = true;
                    btn.className = 'btn btn-sm btn-warning text-dark fw-bold py-0 px-2';
                    btn.innerHTML = '<i class="bi bi-volume-mute me-1"></i>Silenciar';
                }).catch(() => {});
            } else {
                audio.pause();
                activa = false;
                btn.className = 'btn btn-sm btn-outline-light py-0 px-2';
                btn.innerHTML = '<i class="bi bi-music-note-beamed me-1"></i>Música';
            }
        });
        slider.addEventListener('input', () => {
            const v = parseFloat(slider.value);
            audio.volume = v;
            lbl.textContent = Math.round(v * 100) + '%';
        }, { passive: true });
    }
})();
</script>
</body>
</html>
