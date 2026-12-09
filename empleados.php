<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
<<<<<<< HEAD
require_login();
=======
require_admin(); // Candado de administrador activado
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663

$areas_formulario = query_all('SELECT id, nombre FROM areas ORDER BY nombre');
$horario_default = default_employee_schedule();


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        $id = (int) ($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $puesto = trim($_POST['puesto'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $area_id = (int) ($_POST['area_id'] ?? 0);
        $activo = (int) ($_POST['activo'] ?? 1);
        $hora_entrada_programada = normalize_time_value($_POST['hora_entrada_programada'] ?? $horario_default['hora_entrada_programada']);
        $hora_salida_comida_programada = normalize_time_value($_POST['hora_salida_comida_programada'] ?? $horario_default['hora_salida_comida_programada']);
        $hora_regreso_comida_programada = normalize_time_value($_POST['hora_regreso_comida_programada'] ?? $horario_default['hora_regreso_comida_programada']);
        $hora_salida_programada = normalize_time_value($_POST['hora_salida_programada'] ?? $horario_default['hora_salida_programada']);

        $nss = trim($_POST['nss'] ?? '');
        $rfc = trim($_POST['rfc'] ?? '');
        $curp = trim($_POST['curp'] ?? '');
        $contacto_emergencia = trim($_POST['contacto_emergencia'] ?? '');
        $salario_diario = (float) ($_POST['salario_diario'] ?? 0);

        if ($nombre === '' || $apellido === '' || $puesto === '' || $area_id <= 0) {
            set_flash('error', 'Completa nombre, apellido, puesto y area.');
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('error', 'Escribe un correo valido.');
        } elseif (
            $hora_entrada_programada === null
            || $hora_salida_comida_programada === null
            || $hora_regreso_comida_programada === null
            || $hora_salida_programada === null
        ) {
            set_flash('error', 'Completa los cuatro horarios programados del empleado.');
        } elseif (($scheduleError = validate_employee_schedule([
            'hora_entrada_programada' => $hora_entrada_programada,
            'hora_salida_comida_programada' => $hora_salida_comida_programada,
            'hora_regreso_comida_programada' => $hora_regreso_comida_programada,
            'hora_salida_programada' => $hora_salida_programada,
        ])) !== null) {
            set_flash('error', $scheduleError);
        } elseif ($id > 0) {
<<<<<<< HEAD
=======
            // ACTUALIZACIÓN DEL EMPLEADO
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
            execute_query(
                'UPDATE empleados SET nombre = ?, apellido = ?, puesto = ?, telefono = ?, email = ?, area_id = ?, activo = ?, hora_entrada_programada = ?, hora_salida_comida_programada = ?, hora_regreso_comida_programada = ?, hora_salida_programada = ?, nss = ?, rfc = ?, curp = ?, contacto_emergencia = ?, salario_diario = ? WHERE id = ?',
                'sssssiisssssssssd',
                [$nombre, $apellido, $puesto, $telefono, $email, $area_id, $activo, $hora_entrada_programada, $hora_salida_comida_programada, $hora_regreso_comida_programada, $hora_salida_programada, $nss, $rfc, $curp, $contacto_emergencia, $salario_diario, $id]
            );
            recalculate_employee_attendance_reports($id);
<<<<<<< HEAD
            set_flash('success', 'Empleado actualizado correctamente.');
        } else {
=======
            
            // --- NUEVO: LÓGICA DE SUBIDA DE ARCHIVOS ---
            $tipos_documentos = ['archivo_curp' => 'CURP', 'archivo_rfc' => 'RFC'];
            $directorio_subida = __DIR__ . '/uploads/expedientes/';
            
            // Crear carpeta si no existe
            if (!file_exists($directorio_subida)) {
                mkdir($directorio_subida, 0777, true);
            }

            foreach ($tipos_documentos as $input_name => $tipo_doc) {
                if (isset($_FILES[$input_name]) && $_FILES[$input_name]['error'] === UPLOAD_ERR_OK) {
                    $nombre_tmp = $_FILES[$input_name]['tmp_name'];
                    $nombre_archivo_original = basename($_FILES[$input_name]['name']);
                    
                    // Generar un nombre único para que no se sobreescriban
                    $extension = strtolower(pathinfo($nombre_archivo_original, PATHINFO_EXTENSION));
                    $nombre_nuevo = $tipo_doc . '_' . $id . '_' . time() . '.' . $extension;
                    $ruta_destino = $directorio_subida . $nombre_nuevo;
                    $ruta_bd = 'uploads/expedientes/' . $nombre_nuevo;

                    // Mover archivo y guardar en BD
                    if (move_uploaded_file($nombre_tmp, $ruta_destino)) {
                        execute_query(
                            'INSERT INTO documentos_empleados (empleado_id, tipo_documento, nombre_archivo, ruta_archivo) VALUES (?, ?, ?, ?)',
                            'isss',
                            [$id, $tipo_doc, $nombre_archivo_original, $ruta_bd]
                        );
                    }
                }
            }
            // -------------------------------------------

            set_flash('success', 'Empleado y expedientes actualizados correctamente.');
        } else {
            // CREACIÓN DE NUEVO EMPLEADO
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
            execute_query(
                'INSERT INTO empleados (nombre, apellido, puesto, telefono, email, area_id, activo, hora_entrada_programada, hora_salida_comida_programada, hora_regreso_comida_programada, hora_salida_programada, nss, rfc, curp, contacto_emergencia, salario_diario) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'sssssiissssssssd',
                [$nombre, $apellido, $puesto, $telefono, $email, $area_id, $activo, $hora_entrada_programada, $hora_salida_comida_programada, $hora_regreso_comida_programada, $hora_salida_programada, $nss, $rfc, $curp, $contacto_emergencia, $salario_diario]
            );
<<<<<<< HEAD
            set_flash('success', 'Empleado creado correctamente.');
=======
            set_flash('success', 'Empleado creado correctamente. Ya puedes editarlo para subir sus documentos.');
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
        }

        header('Location: empleados.php');
        exit();
    }

    if ($accion === 'eliminar') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            execute_query('DELETE FROM empleados WHERE id = ?', 'i', [$id]);
            set_flash('success', 'Empleado eliminado correctamente.');
        }

        header('Location: empleados.php');
        exit();
    }
}

$empleado_editando = null;
<<<<<<< HEAD

if (isset($_GET['editar']) && ctype_digit((string) $_GET['editar'])) {
    $empleado_editando = query_one(
        'SELECT id, nombre, apellido, puesto, telefono, email, area_id, activo, hora_entrada_programada, hora_salida_comida_programada, hora_regreso_comida_programada, hora_salida_programada FROM empleados WHERE id = ?',
        'i',
        [(int) $_GET['editar']]
    );
=======
$documentos_empleado = []; // Variable para los archivos

if (isset($_GET['editar']) && ctype_digit((string) $_GET['editar'])) {
    $empleado_editando = query_one(
        'SELECT id, nombre, apellido, puesto, telefono, email, area_id, activo, hora_entrada_programada, hora_salida_comida_programada, hora_regreso_comida_programada, hora_salida_programada, nss, rfc, curp, contacto_emergencia, salario_diario FROM empleados WHERE id = ?',
        'i',
        [(int) $_GET['editar']]
    );

    // Obtener los documentos de este empleado
    if ($empleado_editando) {
        $documentos_empleado = query_all(
            'SELECT id, tipo_documento, nombre_archivo, ruta_archivo FROM documentos_empleados WHERE empleado_id = ? ORDER BY fecha_subida DESC',
            'i',
            [(int) $_GET['editar']]
        );
    }
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
}

$empleados = query_all(
    "SELECT
<<<<<<< HEAD
        e.id,
        e.nombre,
        e.apellido,
        e.puesto,
        e.telefono,
        e.email,
        e.activo,
        e.area_id,
        e.hora_entrada_programada,
        e.hora_salida_comida_programada,
        e.hora_regreso_comida_programada,
        e.hora_salida_programada,
        s.estatus AS estatus_hoy,
        a.nombre AS area
=======
        e.id, e.nombre, e.apellido, e.puesto, e.telefono, e.email, e.activo, e.area_id,
        e.hora_entrada_programada, e.hora_salida_comida_programada, e.hora_regreso_comida_programada, e.hora_salida_programada,
        s.estatus AS estatus_hoy, a.nombre AS area
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
    FROM empleados e
    LEFT JOIN areas a ON a.id = e.area_id
    LEFT JOIN (
        SELECT empleado_id, MAX(id_asistencia) AS id_asistencia_hoy
        FROM asistencias
        WHERE fecha = CURDATE()
        GROUP BY empleado_id
    ) ult ON ult.empleado_id = e.id
    LEFT JOIN asistencias s ON s.id_asistencia = ult.id_asistencia_hoy
    ORDER BY e.nombre, e.apellido"
);

$titulo = 'Empleados';
<<<<<<< HEAD
$subtitulo = 'Gestion del personal';
=======
$subtitulo = 'Gestion del personal y Expediente Digital';
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Empleados - Jeser Etiquetas RRHH</title>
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
        <h1>Empleados</h1>
<<<<<<< HEAD
        <p>Aqui se capturan los horarios de cada empleado: entrada, comida y salida, con comida personalizada de maximo 1 hora</p>
=======
        <p>Aquí se capturan los horarios y documentos personales (Expediente Digital)</p>
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
      </div>

      <div class="section-card">
        <div class="table-toolbar">
          <div class="search-box">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Buscar empleado...">
          </div>
          <button class="btn btn-primary" onclick="document.getElementById('modal-emp').style.display='flex'">
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nuevo empleado
          </button>
        </div>

        <?php if ($empleados): ?>
          <div class="table-wrap">
            <table id="tabla-emp">
              <thead>
                <tr>
                  <th>ID Empleado</th>
                  <th>Nombre</th>
                  <th>Puesto</th>
<<<<<<< HEAD
                  <th>ID Area</th>
                  <th>Area</th>
                  <th>Horario</th>
                  <th>Telefono</th>
                  <th>Email</th>
=======
                  <th>Área</th>
                  <th>Horario</th>
                  <th>Teléfono</th>
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
                  <th>Estatus de Hoy</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($empleados as $empleado): ?>
                  <tr>
                    <td><?= h(format_entity_id('EMP', $empleado['id'])) ?></td>
                    <td><?= h(trim($empleado['nombre'] . ' ' . $empleado['apellido'])) ?></td>
                    <td><?= h($empleado['puesto']) ?></td>
<<<<<<< HEAD
                    <td><?= h(format_entity_id('ARE', $empleado['area_id'])) ?></td>
                    <td><?= h($empleado['area'] ?? 'Sin area') ?></td>
                    <td><?= h(format_schedule_label($empleado)) ?></td>
                    <td><?= h($empleado['telefono']) ?></td>
                    <td><?= h($empleado['email']) ?></td>
=======
                    <td><?= h($empleado['area'] ?? 'Sin área') ?></td>
                    <td><?= h(format_schedule_label($empleado)) ?></td>
                    <td><?= h($empleado['telefono']) ?></td>
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
                    <td><span class="badge <?= badge_class_for_employee_attendance((string) ($empleado['estatus_hoy'] ?? '')) ?>"><?= h(label_for_employee_attendance($empleado['estatus_hoy'] ?? null)) ?></span></td>
                    <td>
                      <div class="table-actions">
                        <a href="empleados.php?editar=<?= (int) $empleado['id'] ?>" class="action-btn" title="Editar">
                          <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                        <form method="POST">
                          <input type="hidden" name="accion" value="eliminar">
                          <input type="hidden" name="id" value="<?= (int) $empleado['id'] ?>">
<<<<<<< HEAD
                          <button type="submit" class="action-btn del" title="Eliminar" onclick="return confirm('Se eliminara este empleado. Deseas continuar?')">
=======
                          <button type="submit" class="action-btn del" title="Eliminar" onclick="return confirm('Se eliminará este empleado. ¿Deseas continuar?')">
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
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
            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <p>No hay empleados registrados todavia.</p>
          </div>
        <?php endif; ?>
      </div>
    </main>

    <?php include 'componentes/footer.php'; ?>
  </div>
</div>

<div class="modal-overlay" id="modal-emp" style="display:<?= $empleado_editando ? 'flex' : 'none' ?>">
  <div class="modal modal-wide">
    <div class="modal-header">
      <h3><?= $empleado_editando ? 'Editar empleado' : 'Nuevo empleado' ?></h3>
      <button class="modal-close" onclick="document.getElementById('modal-emp').style.display='none'; clearEditParam();">
        <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
<<<<<<< HEAD
    <form method="POST">
=======
    <form method="POST" enctype="multipart/form-data">
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?= (int) ($empleado_editando['id'] ?? 0) ?>">
      <div class="modal-body">
        <div class="form-grid form-grid-2">
          <div class="field-group">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" value="<?= h($empleado_editando['nombre'] ?? '') ?>" required>
          </div>
          <div class="field-group">
            <label for="apellido">Apellido</label>
            <input type="text" id="apellido" name="apellido" value="<?= h($empleado_editando['apellido'] ?? '') ?>" required>
          </div>
          <div class="field-group">
            <label for="puesto">Puesto</label>
            <input type="text" id="puesto" name="puesto" value="<?= h($empleado_editando['puesto'] ?? '') ?>" required>
          </div>
          <div class="field-group">
            <label for="area_id">Area</label>
            <select id="area_id" name="area_id" required>
              <option value="">Selecciona un area</option>
              <?php foreach ($areas_formulario as $area): ?>
                <option value="<?= (int) $area['id'] ?>" <?= (int) ($empleado_editando['area_id'] ?? 0) === (int) $area['id'] ? 'selected' : '' ?>>
                  <?= h($area['nombre']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field-group">
            <label for="telefono">Telefono</label>
            <input type="text" id="telefono" name="telefono" value="<?= h($empleado_editando['telefono'] ?? '') ?>">
          </div>
          <div class="field-group">
<<<<<<< HEAD
            <label>Estatus</label>
            <div class="field-static">El estatus del empleado ya no se captura manualmente. Se genera automaticamente desde sus registros de asistencia y el horario configurado aqui.</div>
          </div>
          <input type="hidden" id="activo" name="activo" value="<?= (int) ($empleado_editando['activo'] ?? 1) ?>">
          <div class="field-group" style="grid-column:1/-1">
            <label>Horarios del empleado</label>
            <div class="field-static">Todos los horarios del empleado se configuran aqui. Asistencias y reportes usan automaticamente este horario para calcular retardos, comida y salida.</div>
          </div>
          <div class="field-group" style="grid-column:1/-1">
            <label>Datos Adicionales de Recursos Humanos</label>
            <hr>
          </div>
          <div class="field-group">
            <label for="nss">NSS (Seguro Social)</label>
            <input type="text" id="nss" name="nss" value="<?= h($empleado_editando['nss'] ?? '') ?>">
          </div>
          <div class="field-group">
            <label for="rfc">RFC</label>
            <input type="text" id="rfc" name="rfc" value="<?= h($empleado_editando['rfc'] ?? '') ?>">
          </div>
          <div class="field-group">
            <label for="curp">CURP</label>
            <input type="text" id="curp" name="curp" value="<?= h($empleado_editando['curp'] ?? '') ?>">
          </div>
          <div class="field-group">
=======
            <label for="salario_diario">Salario Diario ($)</label>
            <input type="number" step="0.01" id="salario_diario" name="salario_diario" value="<?= h($empleado_editando['salario_diario'] ?? '0.00') ?>" required>
          </div>
          
          <input type="hidden" id="activo" name="activo" value="<?= (int) ($empleado_editando['activo'] ?? 1) ?>">
          
          <div class="field-group" style="grid-column:1/-1">
            <label>Horarios del empleado</label>
            <hr>
          </div>
          <div class="field-group">
            <label for="hora_entrada_programada">Entrada</label>
            <input type="time" id="hora_entrada_programada" name="hora_entrada_programada" value="<?= h(format_time_short($empleado_editando['hora_entrada_programada'] ?? $horario_default['hora_entrada_programada'])) ?>" required>
          </div>
          <div class="field-group">
            <label for="hora_salida_comida_programada">Salida Comida</label>
            <input type="time" id="hora_salida_comida_programada" name="hora_salida_comida_programada" value="<?= h(format_time_short($empleado_editando['hora_salida_comida_programada'] ?? $horario_default['hora_salida_comida_programada'])) ?>" required>
          </div>
          <div class="field-group">
            <label for="hora_regreso_comida_programada">Regreso Comida</label>
            <input type="time" id="hora_regreso_comida_programada" name="hora_regreso_comida_programada" value="<?= h(format_time_short($empleado_editando['hora_regreso_comida_programada'] ?? $horario_default['hora_regreso_comida_programada'])) ?>" required>
          </div>
          <div class="field-group">
            <label for="hora_salida_programada">Salida</label>
            <input type="time" id="hora_salida_programada" name="hora_salida_programada" value="<?= h(format_time_short($empleado_editando['hora_salida_programada'] ?? $horario_default['hora_salida_programada'])) ?>" required>
          </div>

          <div class="field-group" style="grid-column:1/-1">
            <label>Expediente y Documentos Adicionales</label>
            <hr>
          </div>
          <div class="field-group">
            <label for="nss">Número de Seguro Social</label>
            <input type="text" id="nss" name="nss" value="<?= h($empleado_editando['nss'] ?? '') ?>">
          </div>
          <div class="field-group">
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
            <label for="contacto_emergencia">Contacto de Emergencia</label>
            <input type="text" id="contacto_emergencia" name="contacto_emergencia" value="<?= h($empleado_editando['contacto_emergencia'] ?? '') ?>" placeholder="Nombre - Teléfono">
          </div>
          <div class="field-group">
<<<<<<< HEAD
            <label for="salario_diario">Salario Diario ($)</label>
            <input type="number" step="0.01" id="salario_diario" name="salario_diario" value="<?= h($empleado_editando['salario_diario'] ?? '0.00') ?>" required>
=======
            <label for="curp">Clave CURP</label>
            <input type="text" id="curp" name="curp" value="<?= h($empleado_editando['curp'] ?? '') ?>">
          </div>
          <div class="field-group">
            <label for="rfc">Clave RFC</label>
            <input type="text" id="rfc" name="rfc" value="<?= h($empleado_editando['rfc'] ?? '') ?>">
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
          </div>
          <div class="field-group" style="grid-column:1/-1">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= h($empleado_editando['email'] ?? '') ?>" placeholder="correo@jeseretiquetas.com">
          </div>
<<<<<<< HEAD
          <div class="field-group">
            <label for="hora_entrada_programada">Entrada programada</label>
            <input type="time" id="hora_entrada_programada" name="hora_entrada_programada" value="<?= h(format_time_short($empleado_editando['hora_entrada_programada'] ?? $horario_default['hora_entrada_programada'])) ?>" required>
          </div>
          <div class="field-group">
            <label for="hora_salida_comida_programada">Salida a comida</label>
            <input type="time" id="hora_salida_comida_programada" name="hora_salida_comida_programada" value="<?= h(format_time_short($empleado_editando['hora_salida_comida_programada'] ?? $horario_default['hora_salida_comida_programada'])) ?>" required>
          </div>
          <div class="field-group">
            <label for="hora_regreso_comida_programada">Regreso de comida</label>
            <input type="time" id="hora_regreso_comida_programada" name="hora_regreso_comida_programada" value="<?= h(format_time_short($empleado_editando['hora_regreso_comida_programada'] ?? $horario_default['hora_regreso_comida_programada'])) ?>" required>
          </div>
          <div class="field-group">
            <label for="hora_salida_programada">Salida programada</label>
            <input type="time" id="hora_salida_programada" name="hora_salida_programada" value="<?= h(format_time_short($empleado_editando['hora_salida_programada'] ?? $horario_default['hora_salida_programada'])) ?>" required>
          </div>
          <div class="field-group" style="grid-column:1/-1">
            <label>Regla de comida</label>
            <div class="field-static">Cada empleado puede tener un horario de comida distinto. La diferencia entre salida a comida y regreso no puede exceder 1 hora.</div>
          </div>
=======

          <div class="field-group" style="grid-column:1/-1">
            <label>Expediente Digital (Archivos PDF / Imagen)</label>
            <hr style="margin-top:5px; margin-bottom:15px;">
          </div>

          <?php if ($empleado_editando): ?>
            <div class="field-group">
              <label for="archivo_curp">Subir Archivo CURP</label>
              <input type="file" id="archivo_curp" name="archivo_curp" accept=".pdf,image/*">
            </div>
            <div class="field-group">
              <label for="archivo_rfc">Subir Archivo RFC</label>
              <input type="file" id="archivo_rfc" name="archivo_rfc" accept=".pdf,image/*">
            </div>

            <?php if (!empty($documentos_empleado)): ?>
              <div class="field-group" style="grid-column:1/-1">
                <div class="field-static" style="background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 4px solid #3498db;">
                  <strong style="display:block; margin-bottom:10px;">Documentos en el expediente:</strong>
                  <ul style="margin: 0; padding-left: 20px;">
                    <?php foreach ($documentos_empleado as $doc): ?>
                      <li style="margin-bottom: 5px;">
                        <strong><?= h($doc['tipo_documento']) ?>:</strong> 
                        <a href="<?= h($doc['ruta_archivo']) ?>" target="_blank" style="color: #2980b9; text-decoration: none; font-weight: bold;">
                          <?= h($doc['nombre_archivo']) ?>
                        </a>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </div>
            <?php endif; ?>

          <?php else: ?>
            <div class="field-group" style="grid-column:1/-1">
              <div class="field-static" style="background:#fff3cd; color:#856404; padding:15px; border-radius: 6px; border-left: 4px solid #ffeeba;">
                ⚠️ <strong>Nota importante:</strong> Para poder adjuntar archivos físicos, primero guarda la información básica del nuevo empleado. Después haz clic en su botón de "Editar" en la tabla y aparecerán los campos para subir documentos.
              </div>
            </div>
          <?php endif; ?>

>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-emp').style.display='none'; clearEditParam();">Cancelar</button>
<<<<<<< HEAD
        <button type="submit" class="btn btn-primary"><?= $empleado_editando ? 'Actualizar empleado' : 'Guardar empleado' ?></button>
=======
        <button type="submit" class="btn btn-primary"><?= $empleado_editando ? 'Actualizar y Guardar Archivos' : 'Guardar empleado' ?></button>
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
      </div>
    </form>
  </div>
</div>

</body>
</html>
