CREATE DATABASE IF NOT EXISTS recursoshumanos
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE recursoshumanos;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS areas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS empleados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    puesto VARCHAR(100) NOT NULL,
    telefono VARCHAR(30) DEFAULT '',
    email VARCHAR(150) DEFAULT '',
    area_id INT NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    hora_entrada_programada TIME NOT NULL DEFAULT '09:00:00',
    hora_salida_comida_programada TIME NOT NULL DEFAULT '14:00:00',
    hora_regreso_comida_programada TIME NOT NULL DEFAULT '15:00:00',
    hora_salida_programada TIME NOT NULL DEFAULT '18:00:00',
    CONSTRAINT fk_empleado_area
        FOREIGN KEY (area_id) REFERENCES areas(id)
        ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS asistencias (
    id_asistencia INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    estatus ENUM('Presente', 'Tardanza', 'Ausente') NOT NULL,
    hora_entrada TIME NULL,
    hora_salida_comida TIME NULL,
    hora_regreso_comida TIME NULL,
    hora_salida TIME NULL,
    minutos_comida INT NULL,
    tiempo_extra_minutos INT NOT NULL DEFAULT 0,
    incidencias TEXT NULL,
    empleado_id INT NOT NULL,
    UNIQUE KEY uniq_asistencia_empleado_fecha (empleado_id, fecha),
    CONSTRAINT fk_asistencia_empleado
        FOREIGN KEY (empleado_id) REFERENCES empleados(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS reportes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empleado_id INT NOT NULL,
    titulo VARCHAR(200) NOT NULL,
    contenido TEXT,
    fecha DATE NOT NULL,
    origen ENUM('Manual', 'Asistencia') NOT NULL DEFAULT 'Manual',
    asistencia_id INT NULL,
    UNIQUE KEY uniq_reporte_asistencia_auto (asistencia_id),
    CONSTRAINT fk_reporte_empleado
        FOREIGN KEY (empleado_id) REFERENCES empleados(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_reporte_asistencia
        FOREIGN KEY (asistencia_id) REFERENCES asistencias(id_asistencia)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

INSERT IGNORE INTO usuarios (id, usuario, password, nombre) VALUES
    (1, 'admin', '$2y$10$Qd4EPbIQ2SPAbzGqOkWudehsj0h4hD5S1fu1zRKnMGuqL5Kc5aGRq', 'Administrador');

INSERT IGNORE INTO areas (id, nombre, activo) VALUES
    (1, 'Produccion', 1),
    (2, 'Administracion', 1),
    (3, 'Logistica', 1),
    (4, 'Ventas', 1),
    (5, 'Calidad', 1);

INSERT IGNORE INTO empleados (id, nombre, apellido, puesto, telefono, email, area_id, activo, hora_entrada_programada, hora_salida_comida_programada, hora_regreso_comida_programada, hora_salida_programada) VALUES
    (1, 'Carlos', 'Mendez', 'Operador', '555-1001', 'c.mendez@example.com', 1, 1, '09:00:00', '13:00:00', '14:00:00', '18:00:00'),
    (2, 'Laura', 'Vega', 'Contadora', '555-1002', 'l.vega@example.com', 2, 1, '09:00:00', '14:30:00', '15:30:00', '18:00:00'),
    (3, 'Jorge', 'Ruiz', 'Almacenista', '555-1003', 'j.ruiz@example.com', 3, 1, '09:00:00', '13:30:00', '14:30:00', '18:00:00'),
    (4, 'Ana', 'Torres', 'Ejecutiva', '555-1004', 'a.torres@example.com', 4, 1, '09:00:00', '15:00:00', '16:00:00', '18:00:00'),
    (5, 'Miguel', 'Sosa', 'Operador', '555-1005', 'm.sosa@example.com', 1, 1, '09:00:00', '14:00:00', '15:00:00', '18:00:00'),
    (6, 'Patricia', 'Leon', 'Supervisora', '555-1006', 'p.leon@example.com', 5, 1, '09:00:00', '13:45:00', '14:45:00', '18:00:00');

INSERT IGNORE INTO asistencias (
    id_asistencia,
    fecha,
    estatus,
    hora_entrada,
    hora_salida_comida,
    hora_regreso_comida,
    hora_salida,
    minutos_comida,
    tiempo_extra_minutos,
    incidencias,
    empleado_id
) VALUES
    (1, CURDATE(), 'Presente', '08:58:00', '13:00:00', '14:00:00', '18:20:00', 60, 20, NULL, 1),
    (2, CURDATE(), 'Tardanza', '09:18:00', '14:42:00', '15:50:00', '18:00:00', 68, 0, CONCAT('Entrada registrada a las 09:18; el limite era 09:10.', '\n', 'Tiempo de comida registrado: 1 h 8 min; el maximo permitido es 1 h.'), 2),
    (3, CURDATE(), 'Ausente', NULL, NULL, NULL, NULL, NULL, 0, 'No registro hora de entrada y se marco como ausente.', 3),
    (4, CURDATE(), 'Presente', '08:55:00', '15:00:00', '16:00:00', '18:00:00', 60, 0, NULL, 4),
    (5, CURDATE(), 'Presente', '09:00:00', '14:05:00', '15:05:00', '18:45:00', 60, 45, NULL, 5),
    (6, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Presente', '08:59:00', '13:45:00', '14:45:00', '18:10:00', 60, 10, NULL, 6);

INSERT IGNORE INTO reportes (id, empleado_id, titulo, contenido, fecha, origen, asistencia_id) VALUES
    (1, 1, 'Reporte mensual de asistencia', 'Resumen general del mes anterior.', DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'Manual', NULL),
    (2, 2, 'Reporte de tardanzas', 'Seguimiento de incidencias del trimestre.', DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'Manual', NULL),
    (3, 4, 'Resumen de plantilla activa', 'Estado actual del personal en ventas.', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Manual', NULL);
