<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
<<<<<<< HEAD
require_login();
=======
require_admin();
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'generar_nomina') {
    $fecha_inicio = $_POST['fecha_inicio'] ?? '';
    $fecha_fin = $_POST['fecha_fin'] ?? '';

    if ($fecha_inicio === '' || $fecha_fin === '') {
        set_flash('error', 'Por favor selecciona el rango de fechas de la semana.');
    } else {

        $empleados = query_all("SELECT id, salario_diario FROM empleados WHERE activo = 1");

        foreach ($empleados as $emp) {
            $emp_id = (int)$emp['id'];
            $salario_diario = (float)$emp['salario_diario'];


            $asist_totales = query_all(
                "SELECT estatus FROM asistencias WHERE empleado_id = ? AND fecha BETWEEN ? AND ?",
                'iss',
                [$emp_id, $fecha_inicio, $fecha_fin]
            );

            $faltas = 0;
            $retardos = 0;
            $dias_trabajados = 0;

            foreach ($asist_totales as $asist) {
                if ($asist['estatus'] === 'Ausente') {
                    $faltas++;
                } elseif ($asist['estatus'] === 'Tardanza') {
                    $retardos++;
                    $dias_trabajados++;
                } else {
                    $dias_trabajados++;
                }
            }


            $salario_base_periodo = $salario_diario * 5; 

            $comis_row = query_one(
                "SELECT SUM(monto) as total FROM comisiones WHERE empleado_id = ? AND fecha BETWEEN ? AND ?",
                'iss',
                [$emp_id, $fecha_inicio, $fecha_fin]
            );
            $total_comisiones = (float)($comis_row['total'] ?? 0.00);

            $descuento_faltas = $faltas * $salario_diario;

            $descuento_retardos = $retardos * ($salario_diario / 3); 

            $total_deducciones = $descuento_faltas + $descuento_retardos;
            
            $total_pagar = ($salario_base_periodo + $total_comisiones) - $total_deducciones;
            if ($total_pagar < 0) $total_pagar = 0.00; // Evitar sueldos negativos

            $existe_nomina = query_one(
                "SELECT id FROM nominas WHERE empleado_id = ? AND fecha_inicio = ? AND fecha_fin = ?",
                'iss',
                [$emp_id, $fecha_inicio, $fecha_fin]
            );

            if ($existe_nomina) {
                execute_query(
                    "UPDATE nominas SET dias_trabajados = ?, faltas = ?, retardos = ?, salario_base_periodo = ?, total_comisiones = ?, total_deducciones = ?, total_pagar = ? WHERE id = ?",
                    'iiiddddi',
                    [$dias_trabajados, $faltas, $retardos, $salario_base_periodo, $total_comisiones, $total_deducciones, $total_pagar, (int)$existe_nomina['id']]
                );
            } else {
                execute_query(
                    "INSERT INTO nominas (empleado_id, fecha_inicio, fecha_fin, dias_trabajados, faltas, retardos, salario_base_periodo, total_comisiones, total_deducciones, total_pagar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    'issiiidddd',
                    [$emp_id, $fecha_inicio, $fecha_fin, $dias_trabajados, $faltas, $retardos, $salario_base_periodo, $total_comisiones, $total_deducciones, $total_pagar]
                );
            }
        }
        set_flash('success', 'Nóminas calculadas y actualizadas correctamente para la semana seleccionada.');
    }
    header('Location: nominas.php');
    exit();
}

$nominas_calculadas = query_all(
    "SELECT n.*, CONCAT(e.nombre, ' ', e.apellido) AS empleado, e.salario_diario 
     FROM nominas n 
     INNER JOIN empleados e ON e.id = n.empleado_id 
     ORDER BY n.fecha_fin DESC, empleado ASC"
);

$titulo = 'Nóminas';
$subtitulo = 'Cálculo de sueldos, comisiones y deducciones semanales';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nóminas - Recursos Humanos</title>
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
        <h1>Módulo de Nóminas</h1>
        <p>Generación de pagos semanales automatizados con base en asistencias, faltas y retardos analizados.</p>
      </div>

      <div class="section-card" style="margin-bottom: 24px;">
        <h3>Calcular o Actualizar Nómina Semanal</h3>
<<<<<<< HEAD
        <form method="POST" style="margin-top: 15px;">
            <input type="hidden" name="accion" value="generar_nomina">
            <div style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <label>Fecha de Inicio (Lunes)</label>
                    <input type="date" name="fecha_inicio" required style="padding: 8px; border-radius: 6px; border: 1px solid #ccc;">
                </div>
                <div style="display: flex; flex-direction: column; gap: 5px;">
                    <label>Fecha de Fin (Viernes)</label>
                    <input type="date" name="fecha_fin" required style="padding: 8px; border-radius: 6px; border: 1px solid #ccc;">
=======
        <form method="POST" class="payroll-form" style="margin-top: 15px;">
            <input type="hidden" name="accion" value="generar_nomina">
            <div class="payroll-form-row">
                <div class="payroll-field">
                    <label>Fecha de Inicio (Lunes)</label>
                    <input type="date" name="fecha_inicio" required class="payroll-input">
                </div>
                <div class="payroll-field">
                    <label>Fecha de Fin (Viernes)</label>
                    <input type="date" name="fecha_fin" required class="payroll-input">
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
                </div>
                <button type="submit" class="btn btn-primary" style="height: 40px;">
                    Calcular Nómina de la Semana
                </button>
            </div>
        </form>
      </div>

      <div class="section-card">
        <h3>Historial de Pagos Generados</h3>
        <?php if ($nominas_calculadas): ?>
          <div class="table-wrap" style="margin-top: 15px;">
            <table>
              <thead>
                <tr>
                  <th>Empleado</th>
                  <th>Periodo Semanal</th>
                  <th>Salario Diario</th>
                  <th>Días Trab.</th>
                  <th>Retardos</th>
                  <th>Faltas</th>
                  <th>Sueldo Base</th>
                  <th>Comisiones (+)</th>
                  <th>Deducciones (-)</th>
                  <th>Total Neto a Pagar</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($nominas_calculadas as $nom): ?>
                  <tr style="font-weight: 500;">
                    <td><?= h($nom['empleado']) ?></td>
                    <td style="font-size: 13px; color: #555;"><?= h($nom['fecha_inicio'] . ' al ' . $nom['fecha_fin']) ?></td>
                    <td>$<?= number_format((float)$nom['salario_diario'], 2) ?></td>
                    <td style="text-align: center; color: green;"><?= (int)$nom['dias_trabajados'] ?></td>
                    <td style="text-align: center; color: orange;"><?= (int)$nom['retardos'] ?></td>
                    <td style="text-align: center; color: red;"><?= (int)$nom['faltas'] ?></td>
                    <td>$<?= number_format((float)$nom['salario_base_periodo'], 2) ?></td>
<<<<<<< HEAD
                    <td style="color: green;">+$<?= number_format((float)$nom['total_comisiones'], 2) ?></td>
                    <td style="color: red;">-$<?= number_format((float)$nom['total_deducciones'], 2) ?></td>
                    <td style="background: #f1f5f9; font-size: 15px; color: #1e293b; font-weight: bold;">
=======
                    <td class="table-metric-positive">+$<?= number_format((float)$nom['total_comisiones'], 2) ?></td>
                    <td class="table-metric-negative">-$<?= number_format((float)$nom['total_deducciones'], 2) ?></td>
                    <td class="table-metric-total">
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
                        $<?= number_format((float)$nom['total_pagar'], 2) ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p style="margin-top: 15px; color: #777;">No se han generado nóminas todavía. Selecciona un rango de fechas arriba para calcular.</p>
        <?php endif; ?>
      </div>
    </main>

    <?php include 'componentes/footer.php'; ?>
  </div>
</div>

</body>
</html>