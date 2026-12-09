<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
require_login();

$encuesta_id = (int) ($_GET['id'] ?? 0);

// Validar que la encuesta existe y está activa
$encuesta = query_one('SELECT * FROM encuestas WHERE id = ? AND activa = 1', 'i', [$encuesta_id]);
if (!$encuesta) {
    set_flash('error', 'La encuesta no existe o ya no está disponible.');
    header('Location: encuestas.php');
    exit;
}

// Obtener el ID del empleado actual (si está disponible en session)
$empleado_id = (int) ($_SESSION['empleado_id'] ?? 0);
if ($empleado_id <= 0) {
    set_flash('error', 'Debes iniciar sesión como empleado para responder encuestas.');
    header('Location: login.php');
    exit;
}

// Procesar respuestas si es POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $respuestas = $_POST['respuestas'] ?? [];
    
    if (empty($respuestas)) {
        set_flash('error', 'Debes responder al menos una pregunta.');
    } else {
        $todas_guardadas = true;
        foreach ($respuestas as $pregunta_id => $respuesta) {
            $pregunta_id = (int) $pregunta_id;
            $respuesta = trim((string) $respuesta);
            
            if (empty($respuesta)) {
                continue;
            }
            
            // Verificar si ya existe respuesta
            $existe = query_one(
                'SELECT id FROM encuesta_respuestas WHERE encuesta_id = ? AND pregunta_id = ? AND empleado_id = ?',
                'iii',
                [$encuesta_id, $pregunta_id, $empleado_id]
            );
            
            if ($existe) {
                // Actualizar
                execute_query(
                    'UPDATE encuesta_respuestas SET respuesta = ? WHERE encuesta_id = ? AND pregunta_id = ? AND empleado_id = ?',
                    'siii',
                    [$respuesta, $encuesta_id, $pregunta_id, $empleado_id]
                );
            } else {
                // Insertar
                execute_query(
                    'INSERT INTO encuesta_respuestas (encuesta_id, pregunta_id, empleado_id, respuesta) VALUES (?, ?, ?, ?)',
                    'iiis',
                    [$encuesta_id, $pregunta_id, $empleado_id, $respuesta]
                );
            }
        }
        
        set_flash('success', 'Tus respuestas han sido guardadas correctamente.');
        header('Location: encuestas.php?id=' . $encuesta_id);
        exit;
    }
}

// Obtener preguntas de la encuesta
$preguntas = query_all(
    'SELECT * FROM encuesta_preguntas WHERE encuesta_id = ? AND activa = 1 ORDER BY numero_pregunta',
    'i',
    [$encuesta_id]
);

// Obtener respuestas previas del empleado (si existen)
$respuestas_previas = [];
foreach ($preguntas as $preg) {
    $resp_prev = query_one(
        'SELECT respuesta FROM encuesta_respuestas WHERE encuesta_id = ? AND pregunta_id = ? AND empleado_id = ?',
        'iii',
        [$encuesta_id, (int) $preg['id'], $empleado_id]
    );
    if ($resp_prev) {
        $respuestas_previas[(int) $preg['id']] = $resp_prev['respuesta'];
    }
}

$titulo = 'Responder Encuesta';
$subtitulo = $encuesta['titulo'];
$nombre_usuario = $_SESSION['nombre'] ?? $_SESSION['usuario'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($encuesta['titulo']) ?> - Responder</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<div class="layout">
  <?php include 'componentes/menu.php'; ?>

  <div class="main-wrap">
    <?php include 'componentes/header.php'; ?>

    <main class="page-content">
      <?php include 'componentes/flash.php'; ?>

      <div class="survey-header">
        <div>
          <h1><?= h($encuesta['titulo']) ?></h1>
          <p><?= h($encuesta['descripcion']) ?></p>
          <div class="survey-dates">
            <span>Válida hasta: <?= date('d/m/Y', strtotime($encuesta['fecha_fin'])) ?></span>
          </div>
        </div>
        <a href="encuestas.php" class="btn btn-secondary">
          <svg viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
          Volver
        </a>
      </div>

      <div class="section-card">
        <form method="POST" class="survey-form">
          <?php if ($preguntas): ?>
            <?php foreach ($preguntas as $index => $preg): 
              $opciones = $preg['opciones'] ? json_decode($preg['opciones'], true) : [];
              $respuesta_actual = $respuestas_previas[(int) $preg['id']] ?? '';
            ?>
              <div class="question-form-item">
                <div class="question-form-header">
                  <label class="question-form-label">
                    <span class="question-number">Pregunta <?= (int) $preg['numero_pregunta'] ?></span>
                    <p><?= h($preg['texto_pregunta']) ?></p>
                  </label>
                </div>

                <div class="question-form-input">
                  <?php if ($preg['tipo_pregunta'] === 'texto'): ?>
                    <textarea name="respuestas[<?= (int) $preg['id'] ?>]" placeholder="Escribe tu respuesta..." class="form-textarea"><?= h($respuesta_actual) ?></textarea>
                  
                  <?php elseif ($preg['tipo_pregunta'] === 'opcion_multiple' && $opciones): ?>
                    <fieldset class="radio-group">
                      <?php foreach ($opciones as $opcion): ?>
                        <label class="radio-label">
                          <input type="radio" name="respuestas[<?= (int) $preg['id'] ?>]" value="<?= h($opcion) ?>" 
                            <?= $respuesta_actual === $opcion ? 'checked' : '' ?>>
                          <span><?= h($opcion) ?></span>
                        </label>
                      <?php endforeach; ?>
                    </fieldset>
                  
                  <?php elseif ($preg['tipo_pregunta'] === 'escala' && $opciones): ?>
                    <fieldset class="scale-group">
                      <?php foreach ($opciones as $idx => $opcion): ?>
                        <label class="scale-label">
                          <input type="radio" name="respuestas[<?= (int) $preg['id'] ?>]" value="<?= h($opcion) ?>"
                            <?= $respuesta_actual === $opcion ? 'checked' : '' ?>>
                          <span class="scale-value"><?= (int) ($idx + 1) ?></span>
                          <span class="scale-text"><?= h($opcion) ?></span>
                        </label>
                      <?php endforeach; ?>
                    </fieldset>
                  
                  <?php elseif ($preg['tipo_pregunta'] === 'si_no' && $opciones): ?>
                    <fieldset class="radio-group">
                      <?php foreach ($opciones as $opcion): ?>
                        <label class="radio-label">
                          <input type="radio" name="respuestas[<?= (int) $preg['id'] ?>]" value="<?= h($opcion) ?>"
                            <?= $respuesta_actual === $opcion ? 'checked' : '' ?>>
                          <span><?= h($opcion) ?></span>
                        </label>
                      <?php endforeach; ?>
                    </fieldset>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>

            <div class="survey-form-actions">
              <button type="submit" class="btn btn-primary">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                Enviar respuestas
              </button>
            </div>
          <?php else: ?>
            <div class="no-data">
              <p>Esta encuesta no tiene preguntas aún.</p>
            </div>
          <?php endif; ?>
        </form>
      </div>
    </main>

    <?php include 'componentes/footer.php'; ?>
  </div>
</div>

</body>
</html>
