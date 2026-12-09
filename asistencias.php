<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
<<<<<<< HEAD
require_login();
=======
require_admin();
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663

$empleados_formulario = query_all(
    "SELECT
        id,
        CONCAT(nombre, ' ', apellido) AS nombre_completo,
        hora_entrada_programada,
        hora_salida_comida_programada,
        hora_regreso_comida_programada,
        hora_salida_programada
    FROM empleados
    WHERE activo = 1
    ORDER BY nombre, apellido"
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        $id = (int) ($_POST['id'] ?? 0);
        $empleado_id = (int) ($_POST['empleado_id'] ?? 0);
        $fecha = trim($_POST['fecha'] ?? '');
        $hora_entrada = normalize_time_value($_POST['hora_entrada'] ?? null);
        $hora_salida_comida = normalize_time_value($_POST['hora_salida_comida'] ?? null);
        $hora_regreso_comida = normalize_time_value($_POST['hora_regreso_comida'] ?? null);
        $hora_salida = normalize_time_value($_POST['hora_salida'] ?? null);

        $empleado = $empleado_id > 0
            ? query_one(
                'SELECT id, hora_entrada_programada, hora_salida_comida_programada, hora_regreso_comida_programada, hora_salida_programada FROM empleados WHERE id = ?',
                'i',
                [$empleado_id]
            )
            : null;

        if ($empleado_id <= 0 || $fecha === '' || !$empleado) {
            set_flash('error', 'Completa empleado y fecha del registro.');
        } else {
            $attendancePayload = [
                'id_asistencia' => $id,
                'empleado_id' => $empleado_id,
                'fecha' => $fecha,
                'hora_entrada' => $hora_entrada,
                'hora_salida_comida' => $hora_salida_comida,
                'hora_regreso_comida' => $hora_regreso_comida,
                'hora_salida' => $hora_salida,
            ];
            $analysis = analyze_attendance($attendancePayload, $empleado);

            if ($id > 0) {
                execute_query(
                    'UPDATE asistencias SET estatus = ?, hora_entrada = ?, hora_salida_comida = ?, hora_regreso_comida = ?, hora_salida = ?, minutos_comida = ?, tiempo_extra_minutos = ?, incidencias = ?, empleado_id = ?, fecha = ? WHERE id_asistencia = ?',
                    'sssssiisisi',
                    [
                        $analysis['estatus'],
                        $analysis['hora_entrada'],
                        $analysis['hora_salida_comida'],
                        $analysis['hora_regreso_comida'],
                        $analysis['hora_salida'],
                        $analysis['minutos_comida'],
                        $analysis['tiempo_extra_minutos'],
                        $analysis['incidencias_texto'],
                        $empleado_id,
                        $fecha,
                        $id,
                    ]
                );
                $attendancePayload['id_asistencia'] = $id;
                sync_attendance_report($empleado, $attendancePayload, $analysis);
                set_flash('success', 'Asistencia actualizada correctamente.');
            } else {
                $registro_existente = query_one(
                    'SELECT id_asistencia FROM asistencias WHERE empleado_id = ? AND fecha = ? LIMIT 1',
                    'is',
                    [$empleado_id, $fecha]
                );

                if ($registro_existente) {
                    $attendanceId = (int) $registro_existente['id_asistencia'];
                    execute_query(
                        'UPDATE asistencias SET estatus = ?, hora_entrada = ?, hora_salida_comida = ?, hora_regreso_comida = ?, hora_salida = ?, minutos_comida = ?, tiempo_extra_minutos = ?, incidencias = ? WHERE id_asistencia = ?',
                        'sssssiisi',
                        [
                            $analysis['estatus'],
                            $analysis['hora_entrada'],
                            $analysis['hora_salida_comida'],
                            $analysis['hora_regreso_comida'],
                            $analysis['hora_salida'],
                            $analysis['minutos_comida'],
                            $analysis['tiempo_extra_minutos'],
                            $analysis['incidencias_texto'],
                            $attendanceId,
                        ]
                    );
                    $attendancePayload['id_asistencia'] = $attendanceId;
                    sync_attendance_report($empleado, $attendancePayload, $analysis);
                    set_flash('success', 'Ya existia un registro para ese empleado y fecha, por lo que se actualizo automaticamente.');
                } else {
                    execute_query(
                        'INSERT INTO asistencias (fecha, estatus, hora_entrada, hora_salida_comida, hora_regreso_comida, hora_salida, minutos_comida, tiempo_extra_minutos, incidencias, empleado_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        'ssssssiisi',
                        [
                            $fecha,
                            $analysis['estatus'],
                            $analysis['hora_entrada'],
                            $analysis['hora_salida_comida'],
                            $analysis['hora_regreso_comida'],
                            $analysis['hora_salida'],
                            $analysis['minutos_comida'],
                            $analysis['tiempo_extra_minutos'],
                            $analysis['incidencias_texto'],
                            $empleado_id,
                        ]
                    );
                    $attendancePayload['id_asistencia'] = (int) db()->insert_id;
                    sync_attendance_report($empleado, $attendancePayload, $analysis);
                    set_flash('success', 'Asistencia registrada correctamente.');
                }
            }
        }

        header('Location: asistencias.php');
        exit();
    }

    if ($accion === 'eliminar') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            delete_attendance_report($id);
            execute_query('DELETE FROM asistencias WHERE id_asistencia = ?', 'i', [$id]);
            set_flash('success', 'Asistencia eliminada correctamente.');
        }

        header('Location: asistencias.php');
        exit();
    }
}

$asistencia_editando = null;

if (isset($_GET['editar']) && ctype_digit((string) $_GET['editar'])) {
    $asistencia_editando = query_one(
        'SELECT id_asistencia, empleado_id, fecha, estatus, hora_entrada, hora_salida_comida, hora_regreso_comida, hora_salida FROM asistencias WHERE id_asistencia = ?',
        'i',
        [(int) $_GET['editar']]
    );
}

$asistencias = query_all(
    "SELECT
        s.id_asistencia,
        s.fecha,
        s.hora_entrada,
        s.hora_salida_comida,
        s.hora_regreso_comida,
        s.hora_salida,
        s.minutos_comida,
        s.tiempo_extra_minutos,
        s.incidencias,
        s.estatus,
        s.empleado_id,
        CONCAT(e.nombre, ' ', e.apellido) AS empleado,
        e.hora_entrada_programada,
        e.hora_salida_comida_programada,
        e.hora_regreso_comida_programada,
        e.hora_salida_programada
    FROM asistencias s
    INNER JOIN empleados e ON e.id = s.empleado_id
    ORDER BY s.fecha DESC, s.id_asistencia DESC"
);

$titulo = 'Asistencias';
$subtitulo = 'Control de entradas, comida y salida';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Asistencias - Jeser Etiquetas RRHH</title>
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
        <h1>Asistencias</h1>
        <p>Registro diario con calculo automatico usando el horario configurado en la seccion de empleados</p>
      </div>

      <div class="section-card">
        <div class="table-toolbar">
          <div class="search-box">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Buscar empleado o fecha...">
          </div>
          <button class="btn btn-primary" onclick="document.getElementById('modal-asist').style.display='flex'">
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Registrar
          </button>
        </div>

        <?php if ($asistencias): ?>
          <div class="table-wrap">
            <table id="tabla-asist">
              <thead>
                <tr>
                  <th>ID Asistencia</th>
                  <th>ID Empleado</th>
                  <th>Empleado</th>
                  <th>Fecha</th>
                  <th>Horario asignado</th>
                  <th>Entrada</th>
                  <th>Comida</th>
                  <th>Salida</th>
                  <th>Estatus</th>
                  <th>Tiempo comida</th>
                  <th>Tiempo extra</th>
                  <th>Incidencias</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($asistencias as $asistencia): ?>
                  <tr>
                    <td><?= h(format_entity_id('ASI', $asistencia['id_asistencia'])) ?></td>
                    <td><?= h(format_entity_id('EMP', $asistencia['empleado_id'])) ?></td>
                    <td><?= h($asistencia['empleado']) ?></td>
                    <td><?= h($asistencia['fecha']) ?></td>
                    <td><?= h(format_schedule_label($asistencia)) ?></td>
                    <td><?= h(format_time_short($asistencia['hora_entrada'] ?? null)) ?></td>
                    <td><?= h(format_time_short($asistencia['hora_salida_comida'] ?? null) . ' - ' . format_time_short($asistencia['hora_regreso_comida'] ?? null)) ?></td>
                    <td><?= h(format_time_short($asistencia['hora_salida'] ?? null)) ?></td>
                    <td><span class="badge <?= badge_class_for_status((string) $asistencia['estatus']) ?>"><?= h($asistencia['estatus']) ?></span></td>
                    <td><?= h(format_minutes_label(isset($asistencia['minutos_comida']) ? (int) $asistencia['minutos_comida'] : null)) ?></td>
                    <td><?= h(format_minutes_label((int) ($asistencia['tiempo_extra_minutos'] ?? 0))) ?></td>
                    <td class="table-preline"><?= h($asistencia['incidencias'] ?: 'Sin incidencias') ?></td>
                    <td>
                      <div class="table-actions">
                        <a href="asistencias.php?editar=<?= (int) $asistencia['id_asistencia'] ?>" class="action-btn" title="Editar">
                          <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                        <form method="POST">
                          <input type="hidden" name="accion" value="eliminar">
                          <input type="hidden" name="id" value="<?= (int) $asistencia['id_asistencia'] ?>">
                          <button type="submit" class="action-btn del" title="Eliminar" onclick="return confirm('Se eliminara esta asistencia. Deseas continuar?')">
                            <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <p>No hay asistencias registradas todavia.</p>
          </div>
        <?php endif; ?>
      </div>
    </main>

    <?php include 'componentes/footer.php'; ?>
  </div>
</div>

<div class="modal-overlay" id="modal-asist" style="display:<?= $asistencia_editando ? 'flex' : 'none' ?>">
  <div class="modal modal-wide">
    <div class="modal-header">
      <h3><?= $asistencia_editando ? 'Editar asistencia' : 'Registrar asistencia' ?></h3>
      <button class="modal-close" onclick="document.getElementById('modal-asist').style.display='none'; clearEditParam();">
        <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?= (int) ($asistencia_editando['id_asistencia'] ?? 0) ?>">
      <div class="modal-body">
        <div class="form-grid form-grid-2">
          <div class="field-group" style="grid-column:1/-1">
            <label for="empleado_id">Empleado</label>
            <select id="empleado_id" name="empleado_id" required>
              <option value="">Selecciona un empleado</option>
              <?php foreach ($empleados_formulario as $empleado): ?>
                <option value="<?= (int) $empleado['id'] ?>" <?= (int) ($asistencia_editando['empleado_id'] ?? 0) === (int) $empleado['id'] ? 'selected' : '' ?>>
                  <?= h($empleado['nombre_completo']) ?> | Horario <?= h(format_schedule_label($empleado)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field-group">
            <label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha" value="<?= h($asistencia_editando['fecha'] ?? date('Y-m-d')) ?>" required>
          </div>
          <div class="field-group">
            <label>Estatus</label>
            <div class="field-static">Se calcula automaticamente con el horario asignado al empleado en la seccion de empleados. La tardanza se marca 10 minutos despues de su hora de entrada programada, y la comida no puede exceder 1 hora.</div>
          </div>
          <div class="field-group">
            <label for="hora_entrada">Hora entrada</label>
            <input type="time" id="hora_entrada" name="hora_entrada" value="<?= h(format_time_short($asistencia_editando['hora_entrada'] ?? null)) ?>">
          </div>
          <div class="field-group">
            <label for="hora_salida_comida">Salida a comida</label>
            <input type="time" id="hora_salida_comida" name="hora_salida_comida" value="<?= h(format_time_short($asistencia_editando['hora_salida_comida'] ?? null)) ?>">
          </div>
          <div class="field-group">
            <label for="hora_regreso_comida">Regreso de comida</label>
            <input type="time" id="hora_regreso_comida" name="hora_regreso_comida" value="<?= h(format_time_short($asistencia_editando['hora_regreso_comida'] ?? null)) ?>">
          </div>
          <div class="field-group">
            <label for="hora_salida">Hora salida final</label>
            <input type="time" id="hora_salida" name="hora_salida" value="<?= h(format_time_short($asistencia_editando['hora_salida'] ?? null)) ?>">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-asist').style.display='none'; clearEditParam();">Cancelar</button>
        <button type="submit" class="btn btn-primary"><?= $asistencia_editando ? 'Actualizar asistencia' : 'Guardar registro' ?></button>
      </div>
    </form>
  </div>
</div>

</body>
</html>
