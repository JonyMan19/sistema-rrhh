<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
<<<<<<< HEAD
require_login();
=======
require_admin();
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar_comision') {
    $empleado_id = (int)($_POST['empleado_id'] ?? 0);
    $fecha = trim($_POST['fecha'] ?? '');
    $concepto = trim($_POST['concepto'] ?? '');
    $monto = (float)($_POST['monto'] ?? 0.00);

    if ($empleado_id <= 0 || $fecha === '' || $concepto === '' || $monto <= 0) {
        set_flash('error', 'Por favor, completa todos los campos con valores válidos (el monto debe ser mayor a 0).');
    } else {
        execute_query(
            "INSERT INTO comisiones (empleado_id, fecha, concepto, monto) VALUES (?, ?, ?, ?)",
            'issd',
            [$empleado_id, $fecha, $concepto, $monto]
        );
        set_flash('success', 'Comisión registrada correctamente. Se verá reflejada en la nómina de esa semana.');
    }
    header('Location: comisiones.php');
    exit();
}

if (isset($_GET['eliminar'])) {
    $id_eliminar = (int)$_GET['eliminar'];
    if ($id_eliminar > 0) {
        execute_query("DELETE FROM comisiones WHERE id = ?", 'i', [$id_eliminar]);
        set_flash('success', 'Comisión eliminada correctamente.');
    }
    header('Location: comisiones.php');
    exit();
}

$empleados_activos = query_all("SELECT id, CONCAT(nombre, ' ', apellido) AS nombre_completo FROM empleados WHERE activo = 1 ORDER BY nombre ASC");

$historial_comisiones = query_all(
    "SELECT c.*, CONCAT(e.nombre, ' ', e.apellido) AS empleado 
     FROM comisiones c 
     INNER JOIN empleados e ON e.id = c.empleado_id 
     ORDER BY c.fecha DESC"
);

$titulo = 'Comisiones';
$subtitulo = 'Gestión de bonos e ingresos extra para los empleados';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Comisiones - Recursos Humanos</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<div class="layout">
  <?php include 'componentes/menu.php'; ?>

  <div class="main-wrap">
    <?php include 'componentes/header.php'; ?>

    <main class="page-content">
      <?php include 'componentes/flash.php'; ?>

      <div class="page-title">
        <h1>Módulo de Comisiones</h1>
        <p>Asigna incentivos económicos o bonos a los empleados para sumarse en sus periodos de nómina.</p>
      </div>

<<<<<<< HEAD
      <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 24px; align-items: start;">
        
        <div class="section-card">
          <h3>Asignar Nueva Comisión</h3>
          <form method="POST" style="margin-top: 15px; display: flex; flex-direction: column; gap: 12px;">
            <input type="hidden" name="accion" value="guardar_comision">
            
            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label>Seleccionar Empleado</label>
                <select name="empleado_id" required style="padding: 8px; border-radius: 6px; border: 1px solid #ccc; background: white;">
=======
      <div class="commission-layout">
        
        <div class="section-card">
          <h3>Asignar Nueva Comisión</h3>
          <form method="POST" class="commission-form" style="margin-top: 15px;">
            <input type="hidden" name="accion" value="guardar_comision">
            
            <div class="field-group">
                <label>Seleccionar Empleado</label>
                <select name="empleado_id" required>
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
                    <option value="">-- Selecciona un empleado --</option>
                    <?php foreach ($empleados_activos as $emp): ?>
                        <option value="<?= $emp['id'] ?>"><?= h($emp['nombre_completo']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

<<<<<<< HEAD
            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label>Fecha de la Comisión</label>
                <input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required style="padding: 8px; border-radius: 6px; border: 1px solid #ccc;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label>Concepto / Motivo</label>
                <input type="text" name="concepto" placeholder="Ej. Bono de puntualidad, Metas logradas" required style="padding: 8px; border-radius: 6px; border: 1px solid #ccc;">
            </div>

            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label>Monto ($)</label>
                <input type="number" step="0.01" name="monto" placeholder="0.00" required style="padding: 8px; border-radius: 6px; border: 1px solid #ccc;">
=======
            <div class="field-group">
                <label>Fecha de la Comisión</label>
                <input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="field-group">
                <label>Concepto / Motivo</label>
                <input type="text" name="concepto" placeholder="Ej. Bono de puntualidad, Metas logradas" required>
            </div>

            <div class="field-group">
                <label>Monto ($)</label>
                <input type="number" step="0.01" name="monto" placeholder="0.00" required>
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top: 10px;">
                Guardar e Inyectar Comisión
            </button>
          </form>
        </div>

        <div class="section-card">
          <h3>Historial de Incentivos Otorgados</h3>
          <?php if ($historial_comisiones): ?>
            <div class="table-wrap" style="margin-top: 15px;">
              <table>
                <thead>
                  <tr>
                    <th>Empleado</th>
                    <th>Fecha</th>
                    <th>Concepto</th>
                    <th>Monto Extra</th>
                    <th>Acción</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($historial_comisiones as $com): ?>
                    <tr>
                      <td><strong><?= h($com['empleado']) ?></strong></td>
                      <td><?= h($com['fecha']) ?></td>
                      <td style="color: #555;"><?= h($com['concepto']) ?></td>
                      <td style="color: green; font-weight: bold;">+$<?= number_format((float)$com['monto'], 2) ?></td>
                      <td>
                        <a href="comisiones.php?eliminar=<?= $com['id'] ?>" 
                           onclick="return confirm('¿Seguro que deseas eliminar esta comisión? El cálculo de la nómina cambiará.');" 
<<<<<<< HEAD
                           style="color: red; text-decoration: none; font-size: 13px;">
=======
                           class="commission-delete-link">
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
                           Eliminar
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p style="margin-top: 15px; color: #777;">No se han registrado incentivos ni comisiones adicionales en este periodo.</p>
          <?php endif; ?>
        </div>

      </div>
    </main>

    <?php include 'componentes/footer.php'; ?>
  </div>
</div>

</body>
</html>