<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

<<<<<<< HEAD
if (isset($_SESSION['usuario'])) {
    header('Location: index.php');
=======
// 1. Modificamos la redirección si ya tiene la sesión iniciada
if (isset($_SESSION['usuario'])) {
    if (($_SESSION['rol'] ?? 'Admin') === 'Admin') {
        header('Location: index.php');
    } else {
        header('Location: portal_empleado.php');
    }
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
    exit();
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($usuario === '' || $password === '') {
        $error = 'Completa usuario y contrasena.';
    } else {
<<<<<<< HEAD
        $registro = query_one(
            'SELECT usuario, nombre, password FROM usuarios WHERE usuario = ? LIMIT 1',
            's',
            [$usuario]
        );

        if ($registro && password_verify($password, $registro['password'])) {
            session_regenerate_id(true);
            $_SESSION['usuario'] = $registro['usuario'];
            $_SESSION['nombre'] = $registro['nombre'];

            header('Location: index.php');
=======
        // 2. Modificamos el query para traer id, rol y empleado_id
        $registro = query_one(
            'SELECT id, usuario, nombre, rol, empleado_id FROM usuarios WHERE usuario = ? AND password = ? LIMIT 1',
            'ss',
            [$usuario, $password]
        );

        if ($registro) {
            // 3. Guardamos los nuevos datos en la sesión
            $_SESSION['usuario_id'] = $registro['id'];
            $_SESSION['usuario'] = $registro['usuario'];
            $_SESSION['nombre'] = $registro['nombre'];
            $_SESSION['rol'] = $registro['rol'];
            $_SESSION['empleado_id'] = $registro['empleado_id'];

            // 4. Redirigimos dependiendo del rol
            if ($registro['rol'] === 'Admin') {
                header('Location: index.php');
            } else {
                header('Location: portal_empleado.php');
            }
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
            exit();
        }

        $error = 'Usuario o contrasena incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jeser Etiquetas - Acceso RRHH</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<div class="login-page">
  <div class="login-panel-left">
    <div class="login-deco-grid"></div>
    <div class="login-brand">
      <div class="login-brand-icon">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </div>
      <h1>Jeser Etiquetas</h1>
      <span>Sistema de Recursos Humanos</span>
    </div>
    <p class="login-tagline">
      Gestiona personal, asistencias y reportes desde un solo panel.
    </p>
  </div>

  <div class="login-panel-right">
    <div class="login-form-wrap">
      <h2>Bienvenido</h2>
      <p>Ingresa tus datos para continuar</p>

      <?php if ($error): ?>
        <div class="login-error"><?= h($error) ?></div>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <div class="form-group">
          <label for="usuario">Usuario</label>
          <div class="input-wrap">
            <input type="text" id="usuario" name="usuario" placeholder="Escribe tu usuario" required>
            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </div>
        </div>

        <div class="form-group">
          <label for="password">Contrasena</label>
          <div class="input-wrap">
            <input type="password" id="password" name="password" placeholder="********" required>
            <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </div>
        </div>

        <button type="submit" class="btn-login">Iniciar sesion</button>
      </form>

      <p class="login-footer-note">Usuario inicial: <strong>admin</strong> / <strong>1234</strong></p>
      <p class="login-footer-note">&copy; <?= date('Y') ?> Jeser Etiquetas</p>
    </div>
  </div>
</div>

</body>
<<<<<<< HEAD
</html>
=======
</html>
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
