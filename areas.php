<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
<<<<<<< HEAD
require_login();
=======
require_admin();
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        $id = (int) ($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $activo = (int) ($_POST['activo'] ?? 1);

        if ($nombre === '') {
            set_flash('error', 'Escribe el nombre del area.');
        } elseif ($id > 0) {
            execute_query('UPDATE areas SET nombre = ?, activo = ? WHERE id = ?', 'sii', [$nombre, $activo, $id]);
            set_flash('success', 'Area actualizada correctamente.');
        } else {
            execute_query('INSERT INTO areas (nombre, activo) VALUES (?, ?)', 'si', [$nombre, $activo]);
            set_flash('success', 'Area creada correctamente.');
        }

        header('Location: areas.php');
        exit();
    }

    if ($accion === 'eliminar') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $empleados_asignados = query_one(
                'SELECT COUNT(*) AS total FROM empleados WHERE area_id = ?',
                'i',
                [$id]
            );

            if ((int) ($empleados_asignados['total'] ?? 0) > 0) {
                set_flash('error', 'No puedes eliminar un area con empleados asignados.');
            } else {
                execute_query('DELETE FROM areas WHERE id = ?', 'i', [$id]);
                set_flash('success', 'Area eliminada correctamente.');
            }
        }

        header('Location: areas.php');
        exit();
    }
}

$area_editando = null;

if (isset($_GET['editar']) && ctype_digit((string) $_GET['editar'])) {
    $area_editando = query_one('SELECT id, nombre, activo FROM areas WHERE id = ?', 'i', [(int) $_GET['editar']]);
}

$areas = query_all(
    "SELECT
        a.id,
        a.nombre,
        a.activo,
        COUNT(e.id) AS empleados
    FROM areas a
    LEFT JOIN empleados e ON e.area_id = a.id
    GROUP BY a.id, a.nombre, a.activo
    ORDER BY a.nombre"
);

$titulo = 'Areas';
$subtitulo = 'Departamentos de la empresa';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Areas - Jeser Etiquetas RRHH</title>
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
        <h1>Areas</h1>
        <p>Administra los departamentos y equipos</p>
      </div>

      <div class="section-card">
        <div class="table-toolbar">
          <div class="search-box">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" placeholder="Buscar area...">
          </div>
          <button class="btn btn-primary" onclick="document.getElementById('modal-area').style.display='flex'">
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nueva area
          </button>
        </div>

        <?php if ($areas): ?>
          <div class="table-wrap">
            <table id="tabla-areas">
              <thead>
                <tr>
                  <th>ID Area</th>
                  <th>Area</th>
                  <th>Empleados asignados</th>
                  <th>Estado</th>
                  <th>Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($areas as $area): ?>
                  <tr>
                    <td><?= h(format_entity_id('ARE', $area['id'])) ?></td>
                    <td><?= h($area['nombre']) ?></td>
                    <td><?= (int) $area['empleados'] ?></td>
                    <td><span class="badge <?= badge_class_for_active($area['activo']) ?>"><?= h(label_for_active($area['activo'], 'Activa', 'Inactiva')) ?></span></td>
                    <td>
                      <div class="table-actions">
                        <a href="areas.php?editar=<?= (int) $area['id'] ?>" class="action-btn" title="Editar">
                          <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                        <form method="POST">
                          <input type="hidden" name="accion" value="eliminar">
                          <input type="hidden" name="id" value="<?= (int) $area['id'] ?>">
                          <button type="submit" class="action-btn del" title="Eliminar" onclick="return confirm('Se eliminara esta area. Deseas continuar?')">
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
            <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <p>No hay areas registradas todavia.</p>
          </div>
        <?php endif; ?>
      </div>
    </main>

    <?php include 'componentes/footer.php'; ?>
  </div>
</div>

<div class="modal-overlay" id="modal-area" style="display:<?= $area_editando ? 'flex' : 'none' ?>">
  <div class="modal">
    <div class="modal-header">
      <h3><?= $area_editando ? 'Editar area' : 'Nueva area' ?></h3>
      <button class="modal-close" onclick="document.getElementById('modal-area').style.display='none'; clearEditParam();">
        <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <form method="POST">
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="id" value="<?= (int) ($area_editando['id'] ?? 0) ?>">
      <div class="modal-body">
        <div class="form-grid">
          <div class="field-group">
            <label for="nombre">Nombre del area</label>
            <input type="text" id="nombre" name="nombre" value="<?= h($area_editando['nombre'] ?? '') ?>" placeholder="Ej. Produccion" required>
          </div>
          <div class="field-group">
            <label for="activo">Estado</label>
            <select id="activo" name="activo">
              <option value="1" <?= (int) ($area_editando['activo'] ?? 1) === 1 ? 'selected' : '' ?>>Activa</option>
              <option value="0" <?= isset($area_editando['activo']) && (int) $area_editando['activo'] === 0 ? 'selected' : '' ?>>Inactiva</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-area').style.display='none'; clearEditParam();">Cancelar</button>
        <button type="submit" class="btn btn-primary"><?= $area_editando ? 'Actualizar area' : 'Guardar area' ?></button>
      </div>
    </form>
  </div>
</div>

</body>
</html>
