<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
<<<<<<< HEAD
require_login();
=======
require_admin();
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663

$stats = query_one(
    "SELECT
        (SELECT COUNT(*) FROM empleados WHERE activo = 1) AS empleados_activos,
        (SELECT COUNT(*) FROM asistencias WHERE fecha = CURDATE() AND estatus = 'Presente') AS presentes_hoy,
        (SELECT COUNT(*) FROM asistencias WHERE YEAR(fecha) = YEAR(CURDATE()) AND MONTH(fecha) = MONTH(CURDATE()) AND estatus = 'Tardanza') AS tardanzas_mes,
        (SELECT COUNT(*) FROM areas WHERE activo = 1) AS areas_activas"
);

$actividad_reciente = query_all(
    "SELECT
        CONCAT(e.nombre, ' ', e.apellido) AS empleado,
        a.nombre AS area,
        s.hora_entrada,
        s.hora_salida,
        s.estatus
    FROM asistencias s
    INNER JOIN empleados e ON e.id = s.empleado_id
    LEFT JOIN areas a ON a.id = e.area_id
    ORDER BY s.fecha DESC, s.id_asistencia DESC
    LIMIT 5"
);

$titulo = 'Dashboard';
$subtitulo = 'Resumen general del sistema';
$nombre_usuario = $_SESSION['nombre'] ?? $_SESSION['usuario'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - Jeser Etiquetas RRHH</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<div class="layout">
  <?php include 'componentes/menu.php'; ?>

  <div class="main-wrap">
    <?php include 'componentes/header.php'; ?>

    <main class="page-content">
      <?php include 'componentes/flash.php'; ?>

      <div class="welcome-card">
        <h2>Hola, <?= h(ucfirst((string) $nombre_usuario)) ?>.</h2>
        <p>Aqui tienes el resumen actualizado de hoy en Jeser Etiquetas.</p>
      </div>

      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon azul">
            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </div>
          <div class="stat-info">
            <strong><?= (int) ($stats['empleados_activos'] ?? 0) ?></strong>
            <p>Empleados activos</p>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon verde">
            <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          </div>
          <div class="stat-info">
            <strong><?= (int) ($stats['presentes_hoy'] ?? 0) ?></strong>
            <p>Presentes hoy</p>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon naranja">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          </div>
          <div class="stat-info">
            <strong><?= (int) ($stats['tardanzas_mes'] ?? 0) ?></strong>
            <p>Tardanzas del mes</p>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon rojo">
            <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
          </div>
          <div class="stat-info">
            <strong><?= (int) ($stats['areas_activas'] ?? 0) ?></strong>
            <p>Areas activas</p>
          </div>
        </div>
      </div>

      <div class="section-card">
        <div class="section-header">
          <div>
            <h3>Actividad reciente</h3>
            <p>Ultimos registros de asistencia</p>
          </div>
          <a href="asistencias.php" class="btn btn-secondary btn-sm">Ver todos</a>
        </div>

        <?php if ($actividad_reciente): ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Empleado</th>
                  <th>Area</th>
                  <th>Hora entrada</th>
                  <th>Hora salida</th>
                  <th>Estado</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($actividad_reciente as $fila): ?>
                  <tr>
                    <td><?= h($fila['empleado']) ?></td>
                    <td><?= h($fila['area'] ?? 'Sin area') ?></td>
                    <td><?= h($fila['hora_entrada'] ?: '--') ?></td>
                    <td><?= h($fila['hora_salida'] ?: '--') ?></td>
                    <td><span class="badge <?= badge_class_for_status((string) $fila['estatus']) ?>"><?= h($fila['estatus']) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <p>No hay asistencias registradas todavia.</p>
          </div>
        <?php endif; ?>
      </div>
    </main>

    <?php include 'componentes/footer.php'; ?>
  </div>
</div>

</body>
</html>
