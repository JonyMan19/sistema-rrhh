<?php
declare(strict_types=1);

// Requerimos tu archivo central de la aplicación
require_once __DIR__ . '/app.php';

// Verificamos que esté logueado
require_login();

// Seguridad: Si un Admin intenta entrar aquí por error, lo regresamos al index
if (($_SESSION['rol'] ?? '') === 'Admin') {
    header('Location: index.php');
    exit;
}

$empleado_id = (int)($_SESSION['empleado_id'] ?? 0);

// 1. Obtener la información del empleado logueado
$mi_informacion = null;
if ($empleado_id > 0) {
    $mi_informacion = query_one(
        "SELECT e.*, a.nombre AS nombre_area 
         FROM empleados e 
         LEFT JOIN areas a ON e.area_id = a.id 
         WHERE e.id = ?",
        'i',
        [$empleado_id]
    );
}

// 2. Obtener los archivos generales disponibles para descargar
$archivos_generales = query_all("SELECT * FROM archivos_generales ORDER BY fecha_subida DESC");

// 3. Obtener las encuestas activas
$encuestas = query_all("SELECT * FROM encuestas WHERE activa = 1 ORDER BY fecha_fin ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Portal del Empleado</title>
  <link rel="stylesheet" href="css/estilos.css"> 
  <style>
    .portal-container { max-width: 1200px; margin: 30px auto; padding: 0 20px; font-family: sans-serif; }
    .welcome-box { background: #34495e; color: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
    .grid-portal { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    @media (max-width: 768px) { .grid-portal { grid-template-columns: 1fr; } }
    .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-top: 4px solid #3498db; margin-bottom: 20px; }
    .card h3 { margin-top: 0; color: #2c3e50; border-bottom: 1px solid #eee; padding-bottom: 10px; }
    .info-line { margin: 10px 0; font-size: 14px; }
    .info-line strong { color: #555; }
    .btn { display: inline-block; background: #3498db; color: #fff; padding: 8px 15px; border-radius: 4px; text-decoration: none; font-size: 14px; }
    .btn:hover { background: #2980b9; }
    .btn-success { background: #2ecc71; }
    .btn-success:hover { background: #27ae60; }
    .header-nav { display: flex; justify-content: space-between; align-items: center; background: #2c3e50; color: #fff; padding: 10px 20px; }
    .header-nav a { color: #ff7675; text-decoration: none; font-weight: bold; }
  </style>
</head>
<body>

  <header class="header-nav">
    <span><strong>Panel del Colaborador</strong></span>
    <span>Hola, <?= h($_SESSION['nombre']) ?> | <a href="logout.php">Cerrar Sesión</a></span>
  </header>

  <main class="portal-container">
    
    <div class="welcome-box">
      <h2>¡Bienvenido a tu espacio de Trabajo!</h2>
      <p>Desde aquí puedes consultar tu expediente, descargar formatos corporativos y responder encuestas internas.</p>
    </div>

    <div class="grid-portal">
      
      <div>
        <div class="card">
          <h3>Mis Datos Generales</h3>
          <?php if ($mi_informacion): ?>
            <div class="info-line"><strong>Nombre Completo:</strong> <?= h($mi_informacion['nombre'] . ' ' . $mi_informacion['apellido']) ?></div>
            <div class="info-line"><strong>Puesto:</strong> <?= h($mi_informacion['puesto']) ?></div>
            <div class="info-line"><strong>Área / Departamento:</strong> <?= h($mi_informacion['nombre_area'] ?? 'Sin área') ?></div>
            <div class="info-line"><strong>Teléfono:</strong> <?= h($mi_informacion['telefono']) ?></div>
            <div class="info-line"><strong>Correo Electrónico:</strong> <?= h($mi_informacion['email']) ?></div>
          <?php else: ?>
            <p style="color: #e74c3c;">Tu usuario no está vinculado a ningún expediente de empleado. Contacta a RRHH.</p>
          <?php endif; ?>
        </div>

        <div class="card">
          <h3>Identificaciones Oficiales (Registradas)</h3>
          <?php if ($mi_informacion): ?>
            <div class="info-line"><strong>CURP:</strong> <?= h($mi_informacion['curp'] ?: 'No registrado') ?></div>
            <div class="info-line"><strong>RFC:</strong> <?= h($mi_informacion['rfc'] ?: 'No registrado') ?></div>
            <div class="info-line"><strong>NSS:</strong> <?= h($mi_informacion['nss'] ?: 'No registrado') ?></div>
            <div class="info-line"><strong>Contacto de Emergencia:</strong> <?= h($mi_informacion['contacto_emergencia'] ?: 'No registrado') ?></div>
          <?php else: ?>
            <p>No hay registros disponibles.</p>
          <?php endif; ?>
        </div>
      </div>

      <div>
        <div class="card">
          <h3>Encuestas de Clima Laboral</h3>
          <?php if (!empty($encuestas)): ?>
            <p>Tienes las siguientes encuestas disponibles:</p>
            <ul>
              <?php foreach ($encuestas as $enc): ?>
                <li style="margin-bottom: 15px;">
                  <strong><?= h($enc['titulo']) ?></strong><br>
                  <small style="color: #7f8c8d;">Disponible hasta: <?= h($enc['fecha_fin']) ?></small><br>
                  <a href="responder_encuesta.php?id=<?= (int)$enc['id'] ?>" class="btn btn-success" style="margin-top: 5px;">Responder Encuesta</a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p style="color: #7f8c8d;">No hay encuestas pendientes por el momento. ¡Gracias!</p>
          <?php endif; ?>
        </div>

        <div class="card">
          <h3>Documentos y Formatos Corporativos</h3>
          <?php if (!empty($archivos_generales)): ?>
            <p>Haz clic en cualquier archivo para descargarlo:</p>
            <table style="width:100%; border-collapse: collapse; font-size: 14px;">
              <thead>
                <tr style="background: #f8f9fa; border-bottom: 2px solid #eee;">
                  <th style="text-align: left; padding: 8px;">Documento</th>
                  <th style="text-align: right; padding: 8px;">Acción</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($archivos_generales as $arc): ?>
                  <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 8px;">
                      <strong><?= h($arc['titulo']) ?></strong><br>
                      <small style="color: #7f8c8d;"><?= h($arc['descripcion']) ?></small>
                    </td>
                    <td style="text-align: right; padding: 8px;">
                      <a href="<?= h($arc['ruta_archivo']) ?>" download class="btn" style="padding: 4px 10px; font-size: 12px;">Descargar</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php else: ?>
            <p style="color: #7f8c8d;">No se han subido archivos de descarga pública todavía.</p>
          <?php endif; ?>
        </div>
      </div>

    </div>

  </main>

</body>
</html>