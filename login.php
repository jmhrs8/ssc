<?php
session_start();
// Configuración de fondo idéntica a tu index
$archivo_fondo = "uploads/sistema/fondo_actual.jpg";

// MODIFICACIÓN 1: Añadimos filemtime como parámetro para romper la caché del navegador en automático si cambia el archivo
$fondo_url = file_exists($archivo_fondo) ? $archivo_fondo . "?v=" . filemtime($archivo_fondo) : "";

// Foto del desarrollador para la firma del login (con caché dinámica)
$archivo_foto_dev = "uploads/sistema/juan_hernandez.jpg";
$foto_dev_url = file_exists($archivo_foto_dev) ? $archivo_foto_dev . "?v=" . filemtime($archivo_foto_dev) : $archivo_foto_dev;

require_once "config/conexion.php"; // Usamos tu archivo PDO
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario_input = $_POST['usuario'] ?? '';
    $password_input = $_POST['password'] ?? '';

    // Buscamos al usuario en la base de datos
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ?");
    $stmt->execute([$usuario_input]);
    $user = $stmt->fetch();

    // Verificamos contraseña y cargamos los datos en la sesión
    if ($user && password_verify($password_input, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['usuario'] = $user['usuario'];
        $_SESSION['nombre']  = $user['nombre'];

        $nivel_limpio = strtoupper(trim($user['nivel']));
        $_SESSION['nivel'] = $nivel_limpio; // CAPTURISTA, LECTURA o ADMIN_GENERAL

        // --- INICIO DE LÓGICA DE PERMISOS ACTUALIZADA ---
        // Obtenemos la cadena de módulos (ej. "siniestros,armamento")
        $modulos_str = strtolower(trim($user['modulo_acceso'] ?? ''));

        // Guardamos la cadena original para usarla en el menú principal
        $_SESSION['modulo_acceso'] = $modulos_str;

        // --- CORRECCIÓN CRÍTICA AQUÍ ---
        // Reseteamos los permisos antiguos a 0
        $_SESSION['permiso_siniestros'] = 0;
        $_SESSION['permiso_radios']     = 0;
        $_SESSION['permiso_personal']   = 0;
        $_SESSION['permiso_armas']      = 0;

        // Si es ADMIN_GENERAL, tiene permiso a TODO automáticamente (para compatibilidad)
        if ($nivel_limpio === 'ADMIN_GENERAL') {
            $_SESSION['permiso_siniestros'] = 1;
            $_SESSION['permiso_radios']     = 1;
            $_SESSION['permiso_personal']   = 1;
            $_SESSION['permiso_armas']      = 1;
        } elseif (!empty($modulos_str)) {
            // Si el usuario tiene módulos asignados (incluido LECTURA),
            // y la cadena contiene "siniestros", activamos el permiso antiguo
            if (strpos($modulos_str, 'siniestros') !== false) {
                $_SESSION['permiso_siniestros'] = 1;
            }
            if (strpos($modulos_str, 'armamento') !== false) {
                $_SESSION['permiso_armas'] = 1; // Mapeo antiguo
            }
            if (strpos($modulos_str, 'personal') !== false) {
                $_SESSION['permiso_personal'] = 1;
            }
            // Nota: 'radios' no estaba en la lista de creación de usuarios original,
            // pero se mantiene por compatibilidad si existía antes.
        }
        // --- FIN DE MODIFICACIÓN ---

        header("Location: index.php");
        exit;
    } else {
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>SSC - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0; padding: 0; min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background-color: #1a1a1a;
        }
        body::before {
            content: "";
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            z-index: -1;
            background-image: url('<?php echo $fondo_url; ?>');
            background-size: cover;
            background-position: center;
            opacity: 0.4;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
            width: 100%;
            max-width: 400px;
            border-top: 5px solid #8b0000;
            backdrop-filter: blur(5px);
        }
        .firma-login {
            margin-top: 20px;
            padding-top: 14px;
            border-top: 1px solid #e5e5e5;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: left;
            font-size: 0.78rem;
            color: #555;
            line-height: 1.35;
        }
        .dev-avatar {
            width: 48px;
            height: 48px;
            object-fit: cover;
            border: 2px solid #8b0000;
            flex-shrink: 0;
        }
        .firma-login a {
            color: #8b0000;
            text-decoration: none;
            font-weight: 600;
        }
        .firma-login a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h3 class="text-center fw-bold mb-1">SSC SYSTEM</h3>
        <p class="text-center text-muted small mb-4">Gestión de Inventarios</p>

        <?php if($error): ?>
            <div class="alert alert-danger py-2 small text-center"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-bold">USUARIO</label>
                <input type="text" name="usuario" class="form-control" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label small fw-bold">CONTRASEÑA</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-dark w-100 py-2">ENTRAR AL PANEL</button>
        </form>

        <div class="firma-login">
            <img src="<?php echo htmlspecialchars($foto_dev_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Ing. Juan Manuel" class="rounded-circle dev-avatar me-3 shadow-sm">
            <div>
                Diseñado por el <strong>Ing. Juan Manuel Hernández Lugo</strong><br>
                <a href="mailto:jmhrs8@gmail.com">jmhrs8@gmail.com</a>
            </div>
        </div>
    </div>
</body>
</html>
