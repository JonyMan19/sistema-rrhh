<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

set_exception_handler(function ($exception): void {
    http_response_code(500);

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Error</title>';
    echo '<style>body{font-family:Arial,sans-serif;background:#f8fafc;color:#1e293b;padding:32px}';
    echo '.box{max-width:860px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px}';
    echo 'h1{margin-top:0}code,pre{background:#f1f5f9;border-radius:8px;padding:2px 6px}pre{padding:16px;overflow:auto}</style>';
    echo '</head><body><div class="box">';
    echo '<h1>La aplicacion encontro un error</h1>';
    echo '<p><strong>Mensaje:</strong> ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p>Revisa que MySQL este encendido, que hayas importado <code>recursoshumanos.sql</code> y que la version de PHP sea compatible.</p>';
    echo '<pre>' . htmlspecialchars($exception->getFile() . ':' . $exception->getLine(), ENT_QUOTES, 'UTF-8') . '</pre>';
    echo '</div></body></html>';
});

require_once __DIR__ . '/db.connect.php';

function db(): mysqli
{
    global $conexion;

    if (!$conexion instanceof mysqli) {
        throw new RuntimeException('La conexion a la base de datos no esta disponible.');
    }

    return $conexion;
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function format_entity_id(string $prefix, $id): string
{
    $number = (int) $id;

    if ($number <= 0) {
        return '--';
    }

    return strtoupper($prefix) . '-' . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
}

function schema_identifier(string $name): string
{
    return '`' . str_replace('`', '``', $name) . '`';
}

function table_exists(string $table): bool
{
    $escapedTable = db()->real_escape_string($table);
    $result = db()->query("SHOW TABLES LIKE '{$escapedTable}'");

    if (!$result) {
        return false;
    }

    $exists = $result->num_rows > 0;
    $result->close();

    return $exists;
}

function table_has_column(string $table, string $column): bool
{
    if (!table_exists($table)) {
        return false;
    }

    $tableSql = schema_identifier($table);
    $escapedColumn = db()->real_escape_string($column);
    $result = db()->query("SHOW COLUMNS FROM {$tableSql} LIKE '{$escapedColumn}'");

    if (!$result) {
        return false;
    }

    $exists = $result->num_rows > 0;
    $result->close();

    return $exists;
}

function table_has_index(string $table, string $index): bool
{
    if (!table_exists($table)) {
        return false;
    }

    $tableSql = schema_identifier($table);
    $escapedIndex = db()->real_escape_string($index);
    $result = db()->query("SHOW INDEX FROM {$tableSql} WHERE Key_name = '{$escapedIndex}'");

    if (!$result) {
        return false;
    }

    $exists = $result->num_rows > 0;
    $result->close();

    return $exists;
}

function table_has_foreign_key(string $table, string $constraint): bool
{
    if (!table_exists($table)) {
        return false;
    }

    $dbResult = db()->query('SELECT DATABASE() AS db_name');
    $dbRow = $dbResult ? $dbResult->fetch_assoc() : null;
    $databaseName = $dbRow['db_name'] ?? '';

    if ($dbResult) {
        $dbResult->close();
    }

    if ($databaseName === '') {
        return false;
    }

    $escapedDb = db()->real_escape_string($databaseName);
    $escapedTable = db()->real_escape_string($table);
    $escapedConstraint = db()->real_escape_string($constraint);
    $sql = "SELECT 1
        FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = '{$escapedDb}'
          AND TABLE_NAME = '{$escapedTable}'
          AND CONSTRAINT_NAME = '{$escapedConstraint}'
          AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        LIMIT 1";
    $result = db()->query($sql);

    if (!$result) {
        return false;
    }

    $exists = $result->num_rows > 0;
    $result->close();

    return $exists;
}

function ensure_schema_query(string $sql): void
{
    if (!db()->query($sql)) {
        throw new RuntimeException('No se pudo ajustar el esquema: ' . db()->error);
    }
}

function ensure_schema_column(string $table, string $column, string $definition): void
{
    if (table_has_column($table, $column)) {
        return;
    }

    $tableSql = schema_identifier($table);
    $columnSql = schema_identifier($column);
    ensure_schema_query("ALTER TABLE {$tableSql} ADD COLUMN {$columnSql} {$definition}");
}

function ensure_schema_index(string $table, string $index, string $definition): void
{
    if (table_has_index($table, $index)) {
        return;
    }

    $tableSql = schema_identifier($table);
    ensure_schema_query("ALTER TABLE {$tableSql} ADD {$definition}");
}

function ensure_schema_foreign_key(string $table, string $constraint, string $definition): void
{
    if (table_has_foreign_key($table, $constraint)) {
        return;
    }

    $tableSql = schema_identifier($table);
    ensure_schema_query("ALTER TABLE {$tableSql} ADD CONSTRAINT {$constraint} {$definition}");
}

function can_add_attendance_unique_index(): bool
{
    if (!table_exists('asistencias')) {
        return false;
    }

    $result = db()->query(
        "SELECT COUNT(*) AS total
        FROM (
            SELECT empleado_id, fecha
            FROM asistencias
            GROUP BY empleado_id, fecha
            HAVING COUNT(*) > 1
        ) duplicados"
    );

    if (!$result) {
        return false;
    }

    $row = $result->fetch_assoc();
    $result->close();

    return (int) ($row['total'] ?? 0) === 0;
}

function can_add_report_attendance_foreign_key(): bool
{
    if (!table_exists('reportes') || !table_exists('asistencias') || !table_has_column('reportes', 'asistencia_id')) {
        return false;
    }

    $result = db()->query(
        "SELECT COUNT(*) AS total
        FROM reportes r
        LEFT JOIN asistencias a ON a.id_asistencia = r.asistencia_id
        WHERE r.asistencia_id IS NOT NULL
          AND a.id_asistencia IS NULL"
    );

    if (!$result) {
        return false;
    }

    $row = $result->fetch_assoc();
    $result->close();

    return (int) ($row['total'] ?? 0) === 0;
}

function can_add_report_attendance_unique_index(): bool
{
    if (!table_exists('reportes') || !table_has_column('reportes', 'asistencia_id')) {
        return false;
    }

    $result = db()->query(
        "SELECT COUNT(*) AS total
        FROM (
            SELECT asistencia_id
            FROM reportes
            WHERE asistencia_id IS NOT NULL
            GROUP BY asistencia_id
            HAVING COUNT(*) > 1
        ) duplicados"
    );

    if (!$result) {
        return false;
    }

    $row = $result->fetch_assoc();
    $result->close();

    return (int) ($row['total'] ?? 0) === 0;
}

function attendance_config(): array
{
    return [
        'grace_minutes_entry' => 10,
        'tolerance_minutes_secondary' => 5,
        'max_lunch_minutes' => 60,
        'default_schedule' => [
            'hora_entrada_programada' => '09:00:00',
            'hora_salida_comida_programada' => '14:00:00',
            'hora_regreso_comida_programada' => '15:00:00',
            'hora_salida_programada' => '18:00:00',
        ],
    ];
}

function default_employee_schedule(): array
{
    return attendance_config()['default_schedule'];
}

function normalize_time_value($value): ?string
{
    $value = trim((string) $value);

    if ($value === '') {
        return null;
    }

    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value)) {
        return null;
    }

    $parts = array_map('intval', explode(':', $value));
    $hour = $parts[0] ?? 0;
    $minute = $parts[1] ?? 0;
    $second = $parts[2] ?? 0;

    if ($hour > 23 || $minute > 59 || $second > 59) {
        return null;
    }

    return sprintf('%02d:%02d:%02d', $hour, $minute, $second);
}

function time_to_minutes(?string $time): ?int
{
    $normalized = normalize_time_value($time);

    if ($normalized === null) {
        return null;
    }

    [$hours, $minutes] = array_map('intval', explode(':', $normalized));

    return ($hours * 60) + $minutes;
}

function minutes_to_time(int $minutes): string
{
    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;

    return sprintf('%02d:%02d:00', $hours, $mins);
}

function format_time_short(?string $time): string
{
    $normalized = normalize_time_value($time);

    if ($normalized === null) {
        return '--';
    }

    return substr($normalized, 0, 5);
}

function format_minutes_label(?int $minutes): string
{
    if ($minutes === null) {
        return '--';
    }

    $hours = intdiv($minutes, 60);
    $mins = $minutes % 60;

    if ($hours > 0 && $mins > 0) {
        return $hours . ' h ' . $mins . ' min';
    }

    if ($hours > 0) {
        return $hours . ' h';
    }

    return $mins . ' min';
}

function normalize_employee_schedule(array $row): array
{
    $schedule = default_employee_schedule();

    foreach ($schedule as $key => $defaultValue) {
        $schedule[$key] = normalize_time_value($row[$key] ?? $defaultValue) ?? $defaultValue;
    }

    return $schedule;
}

function format_schedule_label(array $row): string
{
    $schedule = normalize_employee_schedule($row);

    return sprintf(
        '%s / %s-%s / %s',
        format_time_short($schedule['hora_entrada_programada']),
        format_time_short($schedule['hora_salida_comida_programada']),
        format_time_short($schedule['hora_regreso_comida_programada']),
        format_time_short($schedule['hora_salida_programada'])
    );
}

function build_attendance_schedule_text(array $schedule): string
{
    return sprintf(
        'Entrada %s, comida %s a %s y salida %s.',
        format_time_short($schedule['hora_entrada_programada']),
        format_time_short($schedule['hora_salida_comida_programada']),
        format_time_short($schedule['hora_regreso_comida_programada']),
        format_time_short($schedule['hora_salida_programada'])
    );
}

function validate_employee_schedule(array $schedule): ?string
{
    $config = attendance_config();
    $entryMinutes = time_to_minutes($schedule['hora_entrada_programada'] ?? null);
    $lunchOutMinutes = time_to_minutes($schedule['hora_salida_comida_programada'] ?? null);
    $lunchBackMinutes = time_to_minutes($schedule['hora_regreso_comida_programada'] ?? null);
    $exitMinutes = time_to_minutes($schedule['hora_salida_programada'] ?? null);

    if ($entryMinutes === null || $lunchOutMinutes === null || $lunchBackMinutes === null || $exitMinutes === null) {
        return 'Completa los cuatro horarios programados del empleado.';
    }

    if ($lunchOutMinutes <= $entryMinutes) {
        return 'La salida a comida debe ser posterior a la hora de entrada.';
    }

    if ($lunchBackMinutes <= $lunchOutMinutes) {
        return 'El regreso de comida debe ser posterior a la salida a comida.';
    }

    if (($lunchBackMinutes - $lunchOutMinutes) > (int) $config['max_lunch_minutes']) {
        return 'Cada empleado puede tener un horario de comida distinto, pero no puede exceder 1 hora.';
    }

    if ($exitMinutes <= $lunchBackMinutes) {
        return 'La salida final debe ser posterior al regreso de comida.';
    }

    return null;
}

function attendance_report_categories(array $analysis): array
{
    $flags = $analysis['flags'] ?? [];
    $categories = [];

    if (!empty($flags['ausencia'])) {
        $categories[] = 'Falta';
    }

    if (!empty($flags['tardanza'])) {
        $categories[] = 'Retardo';
    }

    if (!empty($flags['incumplimiento_comida'])) {
        $categories[] = 'Incumplimiento de comida';
    }

    if (!empty($flags['incumplimiento_salida'])) {
        $categories[] = 'Incumplimiento de salida';
    }

    if (!empty($flags['tiempo_extra'])) {
        $categories[] = 'Tiempo extra';
    }

    if ($categories === []) {
        $categories[] = 'Reporte automatico';
    }

    return array_values(array_unique($categories));
}

function build_attendance_report_title(array $analysis, string $date): string
{
    return implode(' / ', attendance_report_categories($analysis)) . ' del ' . $date;
}

function analyze_attendance(array $attendance, array $employeeSchedule): array
{
    $config = attendance_config();
    $schedule = normalize_employee_schedule($employeeSchedule);

    $actual = [
        'hora_entrada' => normalize_time_value($attendance['hora_entrada'] ?? null),
        'hora_salida_comida' => normalize_time_value($attendance['hora_salida_comida'] ?? null),
        'hora_regreso_comida' => normalize_time_value($attendance['hora_regreso_comida'] ?? null),
        'hora_salida' => normalize_time_value($attendance['hora_salida'] ?? null),
    ];

    $entryMinutes = time_to_minutes($actual['hora_entrada']);
    $lunchOutMinutes = time_to_minutes($actual['hora_salida_comida']);
    $lunchBackMinutes = time_to_minutes($actual['hora_regreso_comida']);
    $exitMinutes = time_to_minutes($actual['hora_salida']);

    $scheduledEntryMinutes = time_to_minutes($schedule['hora_entrada_programada']) ?? 540;
    $scheduledLunchOutMinutes = time_to_minutes($schedule['hora_salida_comida_programada']);
    $scheduledLunchBackMinutes = time_to_minutes($schedule['hora_regreso_comida_programada']);
    $scheduledExitMinutes = time_to_minutes($schedule['hora_salida_programada']);

    // Por defecto iniciamos en Ausente si no hay ningún registro de entrada
    $status = 'Ausente';
    $lunchMinutes = null;
    $extraMinutes = 0;
    $incidents = [];
    
    $flags = [
        'ausencia' => false,
        'tardanza' => false,
        'incumplimiento_comida' => false,
        'incumplimiento_salida' => false,
        'tiempo_extra' => false,
    ];

    if ($entryMinutes === null) {
        $flags['ausencia'] = true;
        $incidents[] = 'No registro hora de entrada y se marco como ausente.';
    } else {
        // --- 1. EVALUACIÓN DE ENTRADA (Tolerancia de 10 minutos) ---
        $entryLimitMinutes = $scheduledEntryMinutes + (int) $config['grace_minutes_entry'];

        if ($entryMinutes > $entryLimitMinutes) {
            $status = 'Tardanza';
            $flags['tardanza'] = true;
            $incidents[] = 'Entrada registrada a las ' . format_time_short($actual['hora_entrada']) . '; excedio los ' . $config['grace_minutes_entry'] . ' min de tolerancia.';
        } else {
            $status = 'Presente';
        }

        // --- 2. EVALUACIÓN DEL TIEMPO DE COMIDA / DESCANSO ---
        if ($actual['hora_salida_comida'] !== null || $actual['hora_regreso_comida'] !== null) {
            if ($actual['hora_salida_comida'] === null || $actual['hora_regreso_comida'] === null) {
                $flags['incumplimiento_comida'] = true;
                $incidents[] = 'Registro de comida incompleto.';
            } else {
                if ($lunchOutMinutes < $entryMinutes) {
                    $flags['incumplimiento_comida'] = true;
                    $incidents[] = 'La salida a comida ocurre antes de la hora de entrada.';
                }

                if ($lunchBackMinutes <= $lunchOutMinutes) {
                    $flags['incumplimiento_comida'] = true;
                    $incidents[] = 'El regreso de comida no puede ser anterior o igual a la salida a comida.';
                } else {
                    $lunchMinutes = $lunchBackMinutes - $lunchOutMinutes;
                    
                    // Si excede la hora permitida (60 min), se le puede considerar retardo o incidencia
                    if ($lunchMinutes > (int) $config['max_lunch_minutes']) {
                        $flags['incumplimiento_comida'] = true;
                        // Opcional: Recursos Humanos suele penalizar si se pasan del descanso
                        if ($status !== 'Tardanza') {
                            $status = 'Tardanza'; // Se convierte en retardo si se pasó de su comida
                        }
                        $incidents[] = 'Tiempo de comida registrado: ' . format_minutes_label($lunchMinutes) . '; el maximo permitido es 1 h.';
                    }
                }
            }
        }

        // --- 3. EVALUACIÓN DE SALIDA FINAL ---
        if ($exitMinutes !== null) {
            if ($exitMinutes < $entryMinutes) {
                $flags['incumplimiento_salida'] = true;
                $incidents[] = 'La hora de salida final no puede ser anterior a la entrada.';
            }

            if ($lunchBackMinutes !== null && $exitMinutes <= $lunchBackMinutes) {
                $flags['incumplimiento_salida'] = true;
                $incidents[] = 'La salida final debe ser posterior al regreso de comida.';
            }

            // Si sale antes de su hora programada sin cumplir sus 8 horas
            if ($scheduledExitMinutes !== null && $exitMinutes < $scheduledExitMinutes) {
                $flags['incumplimiento_salida'] = true;
                $incidents[] = 'Salida anticipada a las ' . format_time_short($actual['hora_salida']) . '; debio ser a las ' . format_time_short($schedule['hora_salida_programada']) . '.';
            }

            // Cálculo de tiempo extra si sale después de la hora programada
            if ($scheduledExitMinutes !== null && $exitMinutes > $scheduledExitMinutes) {
                $extraMinutes = $exitMinutes - $scheduledExitMinutes;
                $flags['tiempo_extra'] = true;
            }
        }
    }

    $incidents = array_values(array_unique($incidents));

    return [
        'estatus' => $status,
        'hora_entrada' => $actual['hora_entrada'],
        'hora_salida_comida' => $actual['hora_salida_comida'],
        'hora_regreso_comida' => $actual['hora_regreso_comida'],
        'hora_salida' => $actual['hora_salida'],
        'minutos_comida' => $lunchMinutes,
        'tiempo_extra_minutos' => $extraMinutes,
        'incidencias' => $incidents,
        'incidencias_texto' => $incidents === [] ? '' : implode("\n", $incidents),
        'horario_texto' => build_attendance_schedule_text($schedule),
        'flags' => $flags,
    ];
}

function query_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db()->prepare($sql);

    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta: ' . db()->error);
    }

    if ($types !== '' && $params !== []) {
        $stmt->bind_param($types, ...$params);
    }

    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo ejecutar la consulta: ' . $error);
    }

    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $rows;
}

function query_one(string $sql, string $types = '', array $params = []): ?array
{
    $rows = query_all($sql, $types, $params);

    return $rows[0] ?? null;
}

function execute_query(string $sql, string $types = '', array $params = []): bool
{
    $stmt = db()->prepare($sql);

    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la consulta: ' . db()->error);
    }

    if ($types !== '' && $params !== []) {
        $stmt->bind_param($types, ...$params);
    }

    $ok = $stmt->execute();

    if (!$ok) {
        $error = $stmt->error;
        $stmt->close();
        throw new RuntimeException('No se pudo ejecutar la consulta: ' . $error);
    }

    $stmt->close();

    return true;
}

function delete_attendance_report(int $attendanceId): void
{
    if ($attendanceId <= 0 || !table_has_column('reportes', 'asistencia_id')) {
        return;
    }

    execute_query('DELETE FROM reportes WHERE asistencia_id = ?', 'i', [$attendanceId]);
}

function sync_attendance_report(array $employee, array $attendance, array $analysis): void
{
    $attendanceId = (int) ($attendance['id_asistencia'] ?? 0);

    if ($attendanceId <= 0) {
        return;
    }

    $extraMinutes = (int) ($analysis['tiempo_extra_minutos'] ?? 0);
    $incidents = $analysis['incidencias'] ?? [];
    $shouldSave = $incidents !== [] || $extraMinutes > 0;
    $existing = query_one('SELECT id FROM reportes WHERE asistencia_id = ?', 'i', [$attendanceId]);

    if (!$shouldSave) {
        if ($existing) {
            execute_query('DELETE FROM reportes WHERE id = ?', 'i', [(int) $existing['id']]);
        }

        return;
    }

    $schedule = normalize_employee_schedule($employee);
    $employeeId = (int) ($attendance['empleado_id'] ?? $employee['id'] ?? 0);
    $date = (string) ($attendance['fecha'] ?? date('Y-m-d'));
    $reportTitle = build_attendance_report_title($analysis, $date);

    $lines = [];
    $lines[] = 'Tipo automatico: ' . implode(', ', attendance_report_categories($analysis)) . '.';
    $lines[] = 'IDs relacionados: empleado ' . format_entity_id('EMP', $employeeId) . ', asistencia ' . format_entity_id('ASI', $attendanceId) . '.';
    $lines[] = 'Horario asignado: ' . build_attendance_schedule_text($schedule);
    $lines[] = sprintf(
        'Registro del dia: entrada %s, comida %s a %s y salida %s.',
        format_time_short($analysis['hora_entrada'] ?? null),
        format_time_short($analysis['hora_salida_comida'] ?? null),
        format_time_short($analysis['hora_regreso_comida'] ?? null),
        format_time_short($analysis['hora_salida'] ?? null)
    );

    if (($analysis['minutos_comida'] ?? null) !== null) {
        $lines[] = 'Tiempo de comida calculado: ' . format_minutes_label((int) $analysis['minutos_comida']) . '.';
    }

    if ($incidents !== []) {
        $lines[] = 'Incidencias detectadas:';

        foreach ($incidents as $incident) {
            $lines[] = '- ' . $incident;
        }
    }

    if ($extraMinutes > 0) {
        $lines[] = 'Tiempo extra registrado: ' . format_minutes_label($extraMinutes) . '.';
    }

    $reportBody = implode("\n", $lines);

    if ($existing) {
        execute_query(
            'UPDATE reportes SET empleado_id = ?, titulo = ?, contenido = ?, fecha = ?, origen = ?, asistencia_id = ? WHERE id = ?',
            'issssii',
            [$employeeId, $reportTitle, $reportBody, $date, 'Asistencia', $attendanceId, (int) $existing['id']]
        );

        return;
    }

    execute_query(
        'INSERT INTO reportes (empleado_id, titulo, contenido, fecha, origen, asistencia_id) VALUES (?, ?, ?, ?, ?, ?)',
        'issssi',
        [$employeeId, $reportTitle, $reportBody, $date, 'Asistencia', $attendanceId]
    );
}

function recalculate_employee_attendance_reports(int $employeeId): void
{
    if ($employeeId <= 0) {
        return;
    }

    $employee = query_one(
        'SELECT id, hora_entrada_programada, hora_salida_comida_programada, hora_regreso_comida_programada, hora_salida_programada FROM empleados WHERE id = ?',
        'i',
        [$employeeId]
    );

    if (!$employee) {
        return;
    }

    $attendances = query_all(
        'SELECT id_asistencia, empleado_id, fecha, hora_entrada, hora_salida_comida, hora_regreso_comida, hora_salida FROM asistencias WHERE empleado_id = ?',
        'i',
        [$employeeId]
    );

    foreach ($attendances as $attendance) {
        $analysis = analyze_attendance($attendance, $employee);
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
                (int) $attendance['id_asistencia'],
            ]
        );
        sync_attendance_report($employee, $attendance, $analysis);
    }
}

function ensure_application_schema(): void
{
    static $done = false;

    if ($done) {
        return;
    }

    $done = true;

    if (!table_exists('empleados') || !table_exists('asistencias') || !table_exists('reportes')) {
        return;
    }

    ensure_schema_column('empleados', 'hora_entrada_programada', "TIME NOT NULL DEFAULT '09:00:00' AFTER activo");
    ensure_schema_column('empleados', 'hora_salida_comida_programada', "TIME NOT NULL DEFAULT '14:00:00' AFTER hora_entrada_programada");
    ensure_schema_column('empleados', 'hora_regreso_comida_programada', "TIME NOT NULL DEFAULT '15:00:00' AFTER hora_salida_comida_programada");
    ensure_schema_column('empleados', 'hora_salida_programada', "TIME NOT NULL DEFAULT '18:00:00' AFTER hora_regreso_comida_programada");
<<<<<<< HEAD
=======
    ensure_schema_column('empleados', 'nss', "VARCHAR(30) DEFAULT '' AFTER hora_salida_programada");
    ensure_schema_column('empleados', 'rfc', "VARCHAR(20) DEFAULT '' AFTER nss");
    ensure_schema_column('empleados', 'curp', "VARCHAR(20) DEFAULT '' AFTER rfc");
    ensure_schema_column('empleados', 'contacto_emergencia', "VARCHAR(150) DEFAULT '' AFTER curp");
    ensure_schema_column('empleados', 'salario_diario', "DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER contacto_emergencia");
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663

    ensure_schema_column('asistencias', 'hora_salida_comida', 'TIME NULL AFTER hora_entrada');
    ensure_schema_column('asistencias', 'hora_regreso_comida', 'TIME NULL AFTER hora_salida_comida');
    ensure_schema_column('asistencias', 'minutos_comida', 'INT NULL AFTER hora_salida');
    ensure_schema_column('asistencias', 'tiempo_extra_minutos', 'INT NOT NULL DEFAULT 0 AFTER minutos_comida');
    ensure_schema_column('asistencias', 'incidencias', 'TEXT NULL AFTER tiempo_extra_minutos');
    if (can_add_attendance_unique_index()) {
        ensure_schema_index('asistencias', 'uniq_asistencia_empleado_fecha', 'UNIQUE KEY uniq_asistencia_empleado_fecha (empleado_id, fecha)');
    }

    ensure_schema_column('reportes', 'origen', "ENUM('Manual', 'Asistencia') NOT NULL DEFAULT 'Manual' AFTER fecha");
    ensure_schema_column('reportes', 'asistencia_id', 'INT NULL AFTER origen');
    if (can_add_report_attendance_unique_index()) {
        ensure_schema_index('reportes', 'uniq_reporte_asistencia_auto', 'UNIQUE KEY uniq_reporte_asistencia_auto (asistencia_id)');
    }
    if (can_add_report_attendance_foreign_key()) {
        ensure_schema_foreign_key(
            'reportes',
            'fk_reporte_asistencia',
            'FOREIGN KEY (asistencia_id) REFERENCES asistencias(id_asistencia) ON DELETE CASCADE ON UPDATE CASCADE'
        );
    }
<<<<<<< HEAD
=======

    ensure_schema_query(
        'CREATE TABLE IF NOT EXISTS comisiones (
            id INT AUTO_INCREMENT PRIMARY KEY,
            empleado_id INT NOT NULL,
            fecha DATE NOT NULL,
            concepto VARCHAR(255) NOT NULL,
            monto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            CONSTRAINT fk_comision_empleado FOREIGN KEY (empleado_id) REFERENCES empleados(id) ON DELETE CASCADE ON UPDATE CASCADE
        )'
    );

    ensure_schema_query(
        'CREATE TABLE IF NOT EXISTS nominas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            empleado_id INT NOT NULL,
            fecha_inicio DATE NOT NULL,
            fecha_fin DATE NOT NULL,
            dias_trabajados INT NOT NULL DEFAULT 0,
            faltas INT NOT NULL DEFAULT 0,
            retardos INT NOT NULL DEFAULT 0,
            salario_base_periodo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            total_comisiones DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            total_deducciones DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            total_pagar DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            CONSTRAINT fk_nomina_empleado FOREIGN KEY (empleado_id) REFERENCES empleados(id) ON DELETE CASCADE ON UPDATE CASCADE,
            UNIQUE KEY uniq_nomina_periodo (empleado_id, fecha_inicio, fecha_fin)
        )'
    );
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
}

ensure_application_schema();

function require_login(): void
{
    if (!isset($_SESSION['usuario'])) {
        header('Location: login.php');
        exit();
    }
}

<<<<<<< HEAD
=======
function require_admin() {
    // Primero validamos que haya sesión iniciada
    require_login();
    
    // Si el usuario no es Admin, lo pateamos a su portal de empleado
    if (($_SESSION['rol'] ?? '') !== 'Admin') {
        header('Location: portal_empleado.php');
        exit();
    }
}

>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function badge_class_for_status(string $status): string
{
    switch ($status) {
        case 'Presente':
            return 'badge-presente';
        case 'Tardanza':
            return 'badge-tardanza';
        case 'Ausente':
            return 'badge-ausente';
        default:
            return 'badge-inactivo';
    }
}

function badge_class_for_employee_attendance(string $status): string
{
    switch ($status) {
        case 'Presente':
        case 'Tardanza':
        case 'Ausente':
            return badge_class_for_status($status);
        default:
            return 'badge-sin-registro';
    }
}

function label_for_employee_attendance(?string $status): string
{
    $status = trim((string) $status);

    return in_array($status, ['Presente', 'Tardanza', 'Ausente'], true)
        ? $status
        : 'Sin registro';
}

function badge_class_for_report_origin(string $origin): string
{
    return $origin === 'Asistencia' ? 'badge-automatico' : 'badge-manual';
}

function label_for_report_origin(string $origin): string
{
    return $origin === 'Asistencia' ? 'Automatico' : 'Manual';
}

function badge_class_for_active($active): string
{
    return (int) $active === 1 ? 'badge-activo' : 'badge-inactivo';
}

function label_for_active($active, string $activeLabel = 'Activo', string $inactiveLabel = 'Inactivo'): string
{
    return (int) $active === 1 ? $activeLabel : $inactiveLabel;
}
