<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
<<<<<<< HEAD
require_login();
=======
require_admin();
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663

$empleados_formulario = query_all(
    "SELECT id, CONCAT(nombre, ' ', apellido) AS nombre_completo
    FROM empleados
    ORDER BY nombre, apellido"
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        $id = (int) ($_POST['id'] ?? 0);
        $empleado_id = (int) ($_POST['empleado_id'] ?? 0);
        $titulo_reporte = trim($_POST['titulo'] ?? '');
        $contenido = trim($_POST['contenido'] ?? '');
        $fecha = trim($_POST['fecha'] ?? '');

        if ($empleado_id <= 0 || $titulo_reporte === '' || $fecha === '') {
            set_flash('error', 'Completa empleado, titulo y fecha del reporte.');
        } elseif ($id > 0) {
            execute_query(
                "UPDATE reportes SET empleado_id = ?, titulo = ?, contenido = ?, fecha = ?, origen = 'Manual', asistencia_id = NULL WHERE id = ? AND origen = 'Manual'",
                'isssi',
                [$empleado_id, $titulo_reporte, $contenido, $fecha, $id]
            );
            set_flash('success', 'Reporte manual actualizado correctamente.');
        } else {
            execute_query(
                'INSERT INTO reportes (empleado_id, titulo, contenido, fecha, origen, asistencia_id) VALUES (?, ?, ?, ?, ?, NULL)',
                'issss',
                [$empleado_id, $titulo_reporte, $contenido, $fecha, 'Manual']
            );
            set_flash('success', 'Reporte manual generado correctamente.');
        }

        header('Location: reportes.php');
        exit();
    }

    if ($accion === 'eliminar') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            execute_query("DELETE FROM reportes WHERE id = ? AND origen = 'Manual'", 'i', [$id]);
            set_flash('success', 'Reporte manual eliminado correctamente.');
        }

        header('Location: reportes.php');
        exit();
    }
}

$reporte_editando = null;

if (isset($_GET['editar']) && ctype_digit((string) $_GET['editar'])) {
    $reporte_editando = query_one(
        'SELECT id, empleado_id, titulo, contenido, fecha, origen FROM reportes WHERE id = ?',
        'i',
        [(int) $_GET['editar']]
    );

    if ($reporte_editando && ($reporte_editando['origen'] ?? 'Manual') !== 'Manual') {
        set_flash('error', 'Los reportes automaticos se editan desde asistencias.');
        header('Location: reportes.php');
        exit();
    }
}

$reportes = query_all(
    "SELECT
        r.id,
        r.empleado_id,
        r.titulo,
        r.contenido,
        r.fecha,
        r.origen,
        r.asistencia_id,
        CONCAT(e.nombre, ' ', e.apellido) AS empleado
    FROM reportes r
    LEFT JOIN empleados e ON e.id = r.empleado_id
    ORDER BY r.fecha DESC, r.id DESC"
);

$titulo = 'Reportes';
$subtitulo = 'Seguimiento manual opcional y automatico del personal';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reportes - Jeser Etiquetas RRHH</title>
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
        <h1>Reportes</h1>
        <p>El reporte manual sigue disponible como opcion; los reportes de asistencia se generan automaticamente</p>
      </div>

      <div class="section-card">
        <div class="table-toolbar">
          <div class="search-box">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Buscar reporte o empleado...">
          </div>
          <button class="btn btn-primary" onclick="document.getElementById('modal-rep').style.display='flex'">
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Reporte manual opcional
          </button>
        </div>

        <?php if ($reportes): ?>
          <div class="table-wrap">
            <table id="tabla-rep">
              <thead>
                <tr>
                  <th>ID Reporte</th>
                  <th>ID Empleado</th>
                  <th>ID Asistencia</th>
                  <th>Empleado</th>
                  <th>Tipo</th>
                  <th>Titulo</th>
                  <th>Detalle</th>
                  <th>Fecha</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($reportes as $reporte): ?>
                  <?php $es_manual = ($reporte['origen'] ?? 'Manual') === 'Manual'; ?>
                  <tr>
                    <td><?= h(format_entity_id('REP', $reporte['id'])) ?></td>
                    <td><?= h(format_entity_id('EMP', $reporte['empleado_id'])) ?></td>
                    <td><?= h($reporte['asistencia_id'] ? format_entity_id('ASI', $reporte['asistencia_id']) : '--') ?></td>
                    <td><?= h($reporte['empleado'] ?? 'Sin asignar') ?></td>
                    <td><span class="badge <?= badge_class_for_report_origin((string) $reporte['origen']) ?>"><?= h(label_for_report_origin((string) $reporte['origen'])) ?></span></td>
                    <td><?= h($reporte['titulo']) ?></td>
                    <td class="table-preline"><?= h($reporte['contenido']) ?></td>
                    <td><?= h($reporte['fecha']) ?></td>
                    <td>
                      <?php if ($es_manual): ?>
                        <div class="table-actions">
                          <a href="reportes.php?editar=<?= (int) $reporte['id'] ?>" class="action-btn" title="Editar">
                            <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                          </a>
                          <form method="POST">
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id" value="<?= (int) $reporte['id'] ?>">
                            <button type="submit" class="action-btn del" title="Eliminar" onclick="return confirm('Se eliminara este reporte. Deseas continuar?')">
                              <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                            </button>
                          </form>
                        </div>
                      <?php else: ?>
                        <span class="table-note">Se actualiza desde asistencias</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="empty-state">
            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <p>No hay reportes registrados todavia.</p>
          </div>
        <?php endif; ?>
      </div>
    </main>

    <?php include 'componentes/footer.php'; ?>
  </div>
</div>

<div class="modal-overlay" id="modal-rep" style="display:<?= $reporte_editando ? 'flex' : 'none' ?>">
  <div class="modal modal-wide">
    <div class="modal-header">
      <h3><?= $reporte_editando ? 'Editar reporte manual' : 'Nuevo reporte manual opcional' ?></h3>
      <button class="modal-close" onclick="document.getElementById('modal-rep').style.display='none'; clearEditParam();">
        <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?= (int) ($reporte_editando['id'] ?? 0) ?>">
      <div class="modal-body">
        <div class="form-grid form-grid-2">
          <div class="field-group" style="grid-column:1/-1">
            <label for="empleado_id">Empleado</label>
            <select id="empleado_id" name="empleado_id" required>
              <option value="">Selecciona un empleado</option>
              <?php foreach ($empleados_formulario as $empleado): ?>
                <option value="<?= (int) $empleado['id'] ?>" <?= (int) ($reporte_editando['empleado_id'] ?? 0) === (int) $empleado['id'] ? 'selected' : '' ?>>
                  <?= h($empleado['nombre_completo']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field-group" style="grid-column:1/-1">
            <label for="titulo">Titulo</label>
            <input type="text" id="titulo" name="titulo" value="<?= h($reporte_editando['titulo'] ?? '') ?>" required>
          </div>
          <div class="field-group" style="grid-column:1/-1">
            <label for="contenido">Detalle</label>
            <textarea id="contenido" name="contenido" rows="6" placeholder="Describe el reporte manual"><?= h($reporte_editando['contenido'] ?? '') ?></textarea>
          </div>
          <div class="field-group">
            <label for="fecha">Fecha</label>
            <input type="date" id="fecha" name="fecha" value="<?= h($reporte_editando['fecha'] ?? date('Y-m-d')) ?>" required>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-rep').style.display='none'; clearEditParam();">Cancelar</button>
        <button type="submit" class="btn btn-primary"><?= $reporte_editando ? 'Actualizar reporte' : 'Guardar reporte' ?></button>
      </div>
    </form>
  </div>
</div>

</body>
</html>
