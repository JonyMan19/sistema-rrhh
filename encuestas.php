<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';
require_admin();
$mes_actual = date('Y-m');

$encuesta_mensual = query_one(
    "SELECT id FROM encuestas WHERE titulo = ?",
    "s",
    ["Encuesta de Clima Laboral $mes_actual"]
);

if (!$encuesta_mensual) {

    execute_query(
        "INSERT INTO encuestas
        (titulo, descripcion, fecha_inicio, fecha_fin, activa)
        VALUES (?, ?, ?, ?, 1)",
        "ssss",
        [
            "Encuesta de Clima Laboral $mes_actual",
            "Encuesta automática mensual de ambiente laboral",
            date('Y-m-01'),
            date('Y-m-t')
        ]
    );

    $nueva_id = db()->insert_id;

    $preguntas = [
        '¿Cómo calificas el ambiente laboral?',
        '¿Te sientes valorado por la empresa?',
        '¿Cómo es la relación con tus compañeros?',
        '¿Cómo calificas la comunicación con tu jefe?',
        '¿Qué mejorarías en tu área?'
    ];

    foreach ($preguntas as $i => $pregunta) {

        execute_query(
            "INSERT INTO encuesta_preguntas
            (encuesta_id, numero_pregunta, texto_pregunta, tipo_pregunta)
            VALUES (?, ?, ?, 'texto')",
            "iis",
            [$nueva_id, $i + 1, $pregunta]
        );
    }
}

$accion = $_GET['accion'] ?? '';
$encuesta_id = (int) ($_GET['id'] ?? 0);

// Obtener lista de encuestas
$encuestas = query_all('SELECT * FROM encuestas ORDER BY fecha_inicio DESC');

// Si se solicita ver una encuesta específica
if ($encuesta_id > 0 || ($accion === 'nueva' && $_SERVER['REQUEST_METHOD'] === 'POST')) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion_form = $_POST['accion_form'] ?? '';
        
        if ($accion_form === 'guardar_encuesta') {
            $titulo = trim($_POST['titulo'] ?? '');
            $descripcion = trim($_POST['descripcion'] ?? '');
            $fecha_inicio = $_POST['fecha_inicio'] ?? '';
            $fecha_fin = $_POST['fecha_fin'] ?? '';
            
            if (empty($titulo) || empty($fecha_inicio) || empty($fecha_fin)) {
                set_flash('error', 'Completa el título y las fechas de la encuesta.');
            } elseif (strtotime($fecha_fin) < strtotime($fecha_inicio)) {
                set_flash('error', 'La fecha de fin debe ser posterior a la de inicio.');
            } else {
                // Verificar si ya existe una encuesta con el mismo título
                $existe = query_one(
                    'SELECT id FROM encuestas WHERE titulo = ?',
                    's',
                    [$titulo]
                );
                if ($existe) {
                    set_flash('error', 'Ya existe una encuesta con ese título.');
                } else {
                    execute_query(
                        'INSERT INTO encuestas (titulo, descripcion, fecha_inicio, fecha_fin) VALUES (?, ?, ?, ?)',
                        'ssss',
                        [$titulo, $descripcion, $fecha_inicio, $fecha_fin]
                    );
                    set_flash('success', 'Encuesta creada correctamente.');
                    $encuesta_id = db()->insert_id;
                    header("Location: encuestas.php?id=$encuesta_id&editar=preguntas");
                    exit;
                }
            }
        } elseif ($accion_form === 'agregar_pregunta') {
            $numero = (int) ($_POST['numero_pregunta'] ?? 0);
            $texto = trim($_POST['texto_pregunta'] ?? '');
            $tipo = $_POST['tipo_pregunta'] ?? 'opcion_multiple';
            $opciones = trim($_POST['opciones'] ?? '');
            
            if (empty($texto) || $numero <= 0) {
                set_flash('error', 'Completa el número y texto de la pregunta.');
            } else {
                $opciones_json = null;
                if (in_array($tipo, ['opcion_multiple', 'escala', 'si_no'], true)) {
                    if ($tipo === 'si_no') {
                        $opciones_json = json_encode(['Sí', 'No']);
                    } elseif ($tipo === 'escala') {
                        $opciones_json = json_encode(['Muy insatisfecho', 'Insatisfecho', 'Neutral', 'Satisfecho', 'Muy satisfecho']);
                    } else {
                        $opciones_array = array_map('trim', explode(',', $opciones));
                        $opciones_json = json_encode($opciones_array);
                    }
                }
                
                execute_query(
                    'INSERT INTO encuesta_preguntas (encuesta_id, numero_pregunta, texto_pregunta, tipo_pregunta, opciones) VALUES (?, ?, ?, ?, ?)',
                    'iisss',
                    [$encuesta_id, $numero, $texto, $tipo, $opciones_json]
                );
                set_flash('success', 'Pregunta agregada correctamente.');
            }
        }
    }
    
    // Obtener datos de la encuesta seleccionada
    $encuesta = query_one('SELECT * FROM encuestas WHERE id = ?', 'i', [$encuesta_id]);
    if (!$encuesta) {
        set_flash('error', 'Encuesta no encontrada.');
        header('Location: encuestas.php');
        exit;
    }
    
    $preguntas = query_all(
        'SELECT * FROM encuesta_preguntas WHERE encuesta_id = ? ORDER BY numero_pregunta',
        'i',
        [$encuesta_id]
    );
    
    // Calcular estadísticas
    $total_empleados = query_one('SELECT COUNT(*) as total FROM empleados WHERE activo = 1')['total'];
    
    // Respuestas por pregunta
    $respuestas_por_pregunta = query_all(
        'SELECT ep.id, ep.numero_pregunta, ep.texto_pregunta, COUNT(er.id) as total_respuestas
         FROM encuesta_preguntas ep
         LEFT JOIN encuesta_respuestas er ON er.pregunta_id = ep.id
         WHERE ep.encuesta_id = ?
         GROUP BY ep.id
         ORDER BY ep.numero_pregunta',
        'i',
        [$encuesta_id]
    );
    
    // Total de respuestas únicas por empleado
    $total_respondidos = query_one(
        'SELECT COUNT(DISTINCT empleado_id) as total FROM encuesta_respuestas WHERE encuesta_id = ?',
        'i',
        [$encuesta_id]
    )['total'];
    
    $pendientes = $total_empleados - $total_respondidos;
    $porcentaje_respondidos = $total_empleados > 0 ? round(($total_respondidos / $total_empleados) * 100) : 0;
    
    // Volumen de respuestas por mes
    $respuestas_por_mes = query_all(
        'SELECT DATE_FORMAT(fecha_respuesta, "%b") as mes, MONTH(fecha_respuesta) as mes_num, COUNT(*) as total
         FROM encuesta_respuestas
         WHERE encuesta_id = ?
         GROUP BY YEAR(fecha_respuesta), MONTH(fecha_respuesta)
         ORDER BY fecha_respuesta',
        'i',
        [$encuesta_id]
    );
    
    $titulo = $encuesta['titulo'];
    $subtitulo = 'Ver y gestionar respuestas';
    $mostrar_encuesta = true;
} else {
    $titulo = 'Encuestas Laborales';
    $subtitulo = 'Gestión de encuestas y clima laboral';
    $mostrar_encuesta = false;
}

$nombre_usuario = $_SESSION['nombre'] ?? $_SESSION['usuario'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($titulo) ?> - Jeser Etiquetas RRHH</title>
  <link rel="stylesheet" href="css/estilos.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="layout">
  <?php include 'componentes/menu.php'; ?>

  <div class="main-wrap">
    <?php include 'componentes/header.php'; ?>

    <main class="page-content">
      <?php include 'componentes/flash.php'; ?>

      <?php if ($mostrar_encuesta && $encuesta): ?>
        <?php if (isset($_GET['editar']) && $_GET['editar'] === 'preguntas'): ?>

<div class="section-card">
    <h3>Agregar preguntas</h3>

    <form method="POST">
        <input type="hidden" name="accion_form" value="agregar_pregunta">

        <div class="form-group">
            <label>Número</label>
            <input type="number"
                   name="numero_pregunta"
                   value="<?= count($preguntas)+1 ?>"
                   required>
        </div>

        <div class="form-group">
            <label>Pregunta</label>
            <input type="text"
                   name="texto_pregunta"
                   required>
        </div>

        <div class="form-group">
            <label>Tipo</label>

            <select name="tipo_pregunta">
                <option value="texto">Texto</option>
                <option value="opcion_multiple">Opción múltiple</option>
                <option value="escala">Escala</option>
                <option value="si_no">Sí / No</option>
            </select>
        </div>

        <div class="form-group">
            <label>Opciones (separadas por coma)</label>
            <input type="text"
                   name="opciones"
                   placeholder="Excelente,Buena,Regular,Mala">
        </div>

        <button type="submit" class="btn btn-primary">
            Agregar pregunta
        </button>
    </form>
</div>

<?php endif; ?>
<a href="encuestas.php?id=<?= $encuesta_id ?>"
   class="btn btn-success">
   Finalizar encuesta
</a>

        <!-- VISTA DE ENCUESTA ESPECÍFICA -->
        <div class="survey-header">
          <div>
            <h1><?= h($encuesta['titulo']) ?></h1>
            <p><?= h($encuesta['descripcion']) ?></p>
            <div class="survey-dates">
              <span>Inicio: <?= date('d/m/Y', strtotime($encuesta['fecha_inicio'])) ?></span>
              <span>Fin: <?= date('d/m/Y', strtotime($encuesta['fecha_fin'])) ?></span>
            </div>
          </div>
          <a href="encuestas.php" class="btn btn-secondary">
            <svg viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            Volver
          </a>
        </div>

        <!-- ESTADÍSTICAS -->
        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-icon azul">
              <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <div class="stat-info">
              <strong><?= $total_empleados ?></strong>
              <p>personas</p>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-icon verde">
              <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div class="stat-info">
              <strong><?= $total_respondidos ?></strong>
              <p>Respuestas totales</p>
            </div>
          </div>

          <div class="stat-card">
            <div class="stat-icon naranja">
              <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
            </div>
            <div class="stat-info">
              <strong><?= $pendientes ?></strong>
              <p>Pendientes de responder</p>
            </div>
          </div>
        </div>

        <!-- GRÁFICOS -->
        <div class="charts-grid">
          <div class="chart-card">
            <h3>Respondido</h3>
            <div class="chart-container-pie">
              <canvas id="chartRespondido"></canvas>
              <div class="chart-center-text">
                <div class="chart-percent"><?= $porcentaje_respondidos ?>%</div>
              </div>
            </div>
          </div>

          <div class="chart-card">
            <h3>Volumen de respuestas</h3>
            <div class="chart-container">
              <canvas id="chartVolumen"></canvas>
            </div>
          </div>
        </div>

        <!-- PREGUNTAS Y RESPUESTAS -->
        <div class="section-card">
          <div class="section-header">
            <div>
              <h3>Preguntas de la encuesta</h3>
              <p>Haz clic en una pregunta para ver las respuestas</p>
            </div>
          </div>

          <div class="questions-list">
            <?php foreach ($respuestas_por_pregunta as $preg): ?>
              <div class="question-item">
                <button class="question-toggle" onclick="toggleQuestion(this)">
                  <div class="question-content">
                    <span class="question-number">Pregunta <?= (int) $preg['numero_pregunta'] ?></span>
                    <p><?= h($preg['texto_pregunta']) ?></p>
                  </div>
                  <div class="question-meta">
                    <span class="question-responses"><?= (int) $preg['total_respuestas'] ?> respuestas</span>
                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                  </div>
                </button>

                <div class="question-answers" style="display: none;">
                  <?php
                  $respuestas_pregunta = query_all(
                      'SELECT er.respuesta, er.fecha_respuesta, e.nombre, e.apellido, a.nombre as area
                       FROM encuesta_respuestas er
                       JOIN empleados e ON e.id = er.empleado_id
                       LEFT JOIN areas a ON a.id = e.area_id
                       WHERE er.pregunta_id = ?
                       ORDER BY er.fecha_respuesta DESC',
                      'i',
                      [(int) $preg['id']]
                  );
                  
                  if ($respuestas_pregunta):
                  ?>
                    <div class="answers-table">
                      <table>
                        <thead>
                          <tr>
                            <th>Empleado</th>
                            <th>Área</th>
                            <th>Respuesta</th>
                            <th>Fecha</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($respuestas_pregunta as $resp): ?>
                            <tr>
                              <td><?= h($resp['nombre'] . ' ' . $resp['apellido']) ?></td>
                              <td><?= h($resp['area'] ?? '-') ?></td>
                              <td><?= h($resp['respuesta']) ?></td>
                              <td><?= date('d/m/Y H:i', strtotime($resp['fecha_respuesta'])) ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php else: ?>
                    <div class="no-data">No hay respuestas para esta pregunta</div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <script>
          function toggleQuestion(btn) {
            const answers = btn.nextElementSibling;
            answers.style.display = answers.style.display === 'none' ? 'block' : 'none';
            btn.classList.toggle('active');
          }

          // Gráfico de pastel - Respondido
          const ctxRespondido = document.getElementById('chartRespondido').getContext('2d');
          new Chart(ctxRespondido, {
            type: 'doughnut',
            data: {
              labels: ['Respondieron', 'Pendiente'],
              datasets: [{
                data: [<?= $total_respondidos ?>, <?= $pendientes ?>],
                backgroundColor: ['#2563eb', '#e2e8f0'],
                borderColor: ['#1d4ed8', '#cbd5e1'],
                borderWidth: 2
              }]
            },
            options: {
              responsive: true,
              maintainAspectRatio: true,
              plugins: {
                legend: {
                  position: 'bottom'
                }
              }
            }
          });

          // Gráfico de barras - Volumen
          const ctxVolumen = document.getElementById('chartVolumen').getContext('2d');
          new Chart(ctxVolumen, {
            type: 'bar',
            data: {
              labels: <?= json_encode(array_map(fn($m) => $m['mes'], $respuestas_por_mes)) ?>,
              datasets: [{
                label: 'Respuestas',
                data: <?= json_encode(array_map(fn($m) => (int) $m['total'], $respuestas_por_mes)) ?>,
                backgroundColor: '#2563eb',
                borderRadius: 6,
                borderSkipped: false
              }]
            },
            options: {
              responsive: true,
              maintainAspectRatio: true,
              plugins: {
                legend: {
                  display: false
                }
              },
              scales: {
                y: {
                  beginAtZero: true
                }
              }
            }
          });
        </script>

      <?php else: ?>
        <!-- VISTA LISTADO DE ENCUESTAS -->
        <div class="page-title">
          <h1>Encuestas Laborales</h1>
          <p>Gestión de encuestas de clima laboral y satisfacción de empleados</p>
        </div>

        <div class="section-card">
          <div class="table-toolbar">
            <div class="search-box">
              <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
              <input type="text" id="searchEncuestas" placeholder="Buscar encuesta...">
            </div>
            <button class="btn btn-primary" onclick="document.getElementById('modal-enc').style.display='flex'">
              <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
              Nueva encuesta
            </button>
          </div>

          <?php if ($encuestas): ?>
            <div class="encuestas-grid">
              <?php foreach ($encuestas as $enc): 
                $total_resp = query_one(
                    'SELECT COUNT(DISTINCT empleado_id) as total FROM encuesta_respuestas WHERE encuesta_id = ?',
                    'i',
                    [(int) $enc['id']]
                )['total'];
                $fecha_hoy = date('Y-m-d');
                $estado = $fecha_hoy > $enc['fecha_fin'] ? 'Cerrada' : 'Activa';
                $badge_class = $estado === 'Activa' ? 'badge-activo' : 'badge-inactivo';
              ?>
                <div class="encuesta-card">
                  <div class="encuesta-card-header">
                    <h3><?= h($enc['titulo']) ?></h3>
                    <span class="badge <?= $badge_class ?>"><?= $estado ?></span>
                  </div>
                  
                  <p class="encuesta-description"><?= h($enc['descripcion']) ?></p>
                  
                  <div class="encuesta-dates">
                    <small>Inicio: <?= date('d/m/Y', strtotime($enc['fecha_inicio'])) ?></small>
                    <small>Fin: <?= date('d/m/Y', strtotime($enc['fecha_fin'])) ?></small>
                  </div>

                  <div class="encuesta-stats">
                    <div class="stat">
                      <span class="stat-label">Respuestas</span>
                      <span class="stat-value"><?= $total_resp ?></span>
                    </div>
                  </div>

                  <div class="encuesta-actions">
                    <a href="encuestas.php?id=<?= (int) $enc['id'] ?>" class="btn btn-primary btn-sm">
                      <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                      Ver detalles
                    </a>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="no-data-message">
              <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
              <h3>No hay encuestas</h3>
              <p>Crea tu primera encuesta para comenzar a recopilar datos sobre el clima laboral</p>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </main>

    <?php include 'componentes/footer.php'; ?>
  </div>
</div>

<!-- MODAL: Nueva Encuesta -->
<div id="modal-enc" class="modal" onclick="if(event.target === this) this.style.display='none'">
  <div class="modal-content">
    <div class="modal-header">
      <h2>Nueva Encuesta</h2>
      <button type="button" class="modal-close" onclick="document.getElementById('modal-enc').style.display='none'">
        <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>

    <form method="POST" action="encuestas.php?accion=nueva">
      <input type="hidden" name="accion_form" value="guardar_encuesta">

      <div class="form-group">
        <label for="titulo">Título de la Encuesta</label>
        <input type="text" id="titulo" name="titulo" placeholder="ej: Encuesta anual de clima laboral" required>
      </div>

      <div class="form-group">
        <label for="descripcion">Descripción</label>
        <textarea id="descripcion" name="descripcion" placeholder="Describe el propósito de la encuesta..." rows="3"></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="fecha_inicio">Fecha de Inicio</label>
          <input type="date" id="fecha_inicio" name="fecha_inicio" required>
        </div>
        <div class="form-group">
          <label for="fecha_fin">Fecha de Fin</label>
          <input type="date" id="fecha_fin" name="fecha_fin" required>
        </div>
      </div>

      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('modal-enc').style.display='none'">
          Cancelar
        </button>
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
          Crear Encuesta
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  // Búsqueda de encuestas
  document.getElementById('searchEncuestas')?.addEventListener('keyup', function(e) {
    const texto = e.target.value.toLowerCase();
    document.querySelectorAll('.encuesta-card').forEach(card => {
      const titulo = card.querySelector('h3').textContent.toLowerCase();
      const descripcion = card.querySelector('.encuesta-description').textContent.toLowerCase();
      card.style.display = (titulo.includes(texto) || descripcion.includes(texto)) ? 'block' : 'none';
    });
  });
</script>

<script>
  document.getElementById('searchEncuestas')?.addEventListener('keyup', function(e) {
    const texto = e.target.value.toLowerCase();
    document.querySelectorAll('.encuesta-card').forEach(card => {
      const titulo = card.querySelector('h3').textContent.toLowerCase();
      const descripcion = card.querySelector('.encuesta-description').textContent.toLowerCase();
      card.style.display = (titulo.includes(texto) || descripcion.includes(texto))
          ? 'block'
          : 'none';
    });
  });
</script>

</body>
</html>