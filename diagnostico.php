<?php


$host = getenv('DB_HOST') ? getenv('DB_HOST') : '127.0.0.1';
$port = getenv('DB_PORT') ? getenv('DB_PORT') : '3306';
$name = getenv('DB_NAME') ? getenv('DB_NAME') : 'recursoshumanos';
$user = getenv('DB_USER') ? getenv('DB_USER') : 'root';
$pass = getenv('DB_PASS') ? getenv('DB_PASS') : '';

$checks = array();
$checks[] = array('label' => 'PHP funcionando', 'ok' => true, 'detail' => 'Version detectada: ' . PHP_VERSION);
$checks[] = array('label' => 'Extension mysqli', 'ok' => extension_loaded('mysqli'), 'detail' => extension_loaded('mysqli') ? 'mysqli esta disponible' : 'mysqli no esta habilitada');
$checks[] = array('label' => 'Archivo principal', 'ok' => file_exists(__DIR__ . '/login.php'), 'detail' => __DIR__ . '/login.php');
$checks[] = array('label' => 'Archivo SQL', 'ok' => file_exists(__DIR__ . '/recursoshumanos.sql'), 'detail' => __DIR__ . '/recursoshumanos.sql');

$dbOk = false;
$tableOk = false;
$dbMessage = 'No se intento la conexion';
$tableMessage = 'Sin revisar';

if (extension_loaded('mysqli')) {
    $conn = @mysqli_connect($host, $user, $pass, $name, (int) $port);

    if ($conn) {
        $dbOk = true;
        $dbMessage = 'Conexion exitosa a ' . $name . ' en ' . $host . ':' . $port;

        $result = @mysqli_query($conn, "SHOW TABLES LIKE 'usuarios'");

        if ($result && mysqli_num_rows($result) > 0) {
            $tableOk = true;
            $tableMessage = 'La tabla usuarios existe';
        } else {
            $tableMessage = 'La tabla usuarios no existe. Importa recursoshumanos.sql';
        }

        mysqli_close($conn);
    } else {
        $dbMessage = 'No se pudo conectar: ' . mysqli_connect_error();
    }
}

$checks[] = array('label' => 'Conexion MySQL', 'ok' => $dbOk, 'detail' => $dbMessage);
$checks[] = array('label' => 'Tabla usuarios', 'ok' => $tableOk, 'detail' => $tableMessage);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Diagnostico RRHH</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 32px; }
    .wrap { max-width: 900px; margin: 0 auto; }
    .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 24px; box-shadow: 0 8px 24px rgba(15,23,42,.06); }
    h1 { margin-top: 0; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th, td { text-align: left; padding: 12px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .ok { color: #166534; font-weight: bold; }
    .bad { color: #991b1b; font-weight: bold; }
    code { background: #f1f5f9; padding: 2px 6px; border-radius: 6px; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <h1>Diagnostico del proyecto RRHH</h1>
      <p>Abre esta pagina desde el navegador con tu servidor local. Si esto carga, PHP esta respondiendo.</p>
      <table>
        <thead>
          <tr>
            <th>Revision</th>
            <th>Estado</th>
            <th>Detalle</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($checks as $check): ?>
            <tr>
              <td><?php echo htmlspecialchars($check['label'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td class="<?php echo $check['ok'] ? 'ok' : 'bad'; ?>">
                <?php echo $check['ok'] ? 'OK' : 'FALLO'; ?>
              </td>
              <td><?php echo htmlspecialchars($check['detail'], ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <p style="margin-top:20px;">Si todo sale OK, entra a <code>login.php</code>.</p>
    </div>
  </div>
</body>
</html>
