<<<<<<< HEAD
CREATE DATABASE IF NOT EXISTS recursoshumanos
=======
DROP DATABASE IF EXISTS recursoshumanos;

CREATE DATABASE recursoshumanos
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE recursoshumanos;

<<<<<<< HEAD
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL
);

=======
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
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
<<<<<<< HEAD
=======
    nss VARCHAR(30) DEFAULT '',
    rfc VARCHAR(20) DEFAULT '',
    curp VARCHAR(20) DEFAULT '',
    contacto_emergencia VARCHAR(150) DEFAULT '',
    salario_diario DECIMAL(10,2) NOT NULL DEFAULT 0.00,
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
    CONSTRAINT fk_empleado_area
        FOREIGN KEY (area_id) REFERENCES areas(id)
        ON UPDATE CASCADE
);

<<<<<<< HEAD
=======
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    rol ENUM('Admin', 'Empleado') NOT NULL DEFAULT 'Empleado',
    empleado_id INT NULL,
    CONSTRAINT fk_usuario_empleado
        FOREIGN KEY (empleado_id) REFERENCES empleados(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
);

>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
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

<<<<<<< HEAD
INSERT IGNORE INTO usuarios (id, usuario, password, nombre) VALUES
    (1, 'admin', '$2y$10$Qd4EPbIQ2SPAbzGqOkWudehsj0h4hD5S1fu1zRKnMGuqL5Kc5aGRq', 'Administrador');
=======
CREATE TABLE IF NOT EXISTS comisiones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empleado_id INT NOT NULL,
    fecha DATE NOT NULL,
    concepto VARCHAR(255) NOT NULL,
    monto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT fk_comision_empleado FOREIGN KEY (empleado_id) REFERENCES empleados(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS nominas (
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
    CONSTRAINT fk_nomina_empleado FOREIGN KEY (empleado_id) REFERENCES empleados(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    UNIQUE KEY uniq_nomina_periodo (empleado_id, fecha_inicio, fecha_fin)
);

CREATE TABLE IF NOT EXISTS encuestas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    descripcion TEXT,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    activa TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_encuesta_titulo (titulo)
);

CREATE TABLE IF NOT EXISTS encuesta_preguntas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    encuesta_id INT NOT NULL,
    numero_pregunta INT NOT NULL,
    texto_pregunta TEXT NOT NULL,
    tipo_pregunta ENUM('texto', 'opcion_multiple', 'escala', 'si_no') NOT NULL DEFAULT 'opcion_multiple',
    opciones JSON,
    activa TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_pregunta_encuesta FOREIGN KEY (encuesta_id) REFERENCES encuestas(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    UNIQUE KEY uniq_pregunta_numero (encuesta_id, numero_pregunta)
);

CREATE TABLE IF NOT EXISTS encuesta_respuestas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    encuesta_id INT NOT NULL,
    pregunta_id INT NOT NULL,
    empleado_id INT NOT NULL,
    respuesta TEXT,
    fecha_respuesta TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_respuesta_encuesta FOREIGN KEY (encuesta_id) REFERENCES encuestas(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_respuesta_pregunta FOREIGN KEY (pregunta_id) REFERENCES encuesta_preguntas(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_respuesta_empleado FOREIGN KEY (empleado_id) REFERENCES empleados(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    UNIQUE KEY uniq_respuesta (encuesta_id, pregunta_id, empleado_id)
);

-- ==========================================
-- NUEVAS TABLAS DE EXPEDIENTES, ARCHIVOS Y PTV
-- ==========================================
CREATE TABLE IF NOT EXISTS documentos_empleados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empleado_id INT NOT NULL,
    tipo_documento VARCHAR(50) NOT NULL, 
    nombre_archivo VARCHAR(255) NOT NULL, 
    ruta_archivo VARCHAR(255) NOT NULL, 
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_documento_empleado
        FOREIGN KEY (empleado_id) REFERENCES empleados(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS archivos_generales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT,
    nombre_archivo VARCHAR(255) NOT NULL,
    ruta_archivo VARCHAR(255) NOT NULL,
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    subido_por INT NOT NULL, 
    CONSTRAINT fk_archivo_usuario
        FOREIGN KEY (subido_por) REFERENCES usuarios(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

CREATE TABLE IF NOT EXISTS ptv_historial (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empleado_id INT NOT NULL,
    anio INT NOT NULL,
    dias_trabajados INT NOT NULL DEFAULT 0,
    salario_anual DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    monto_ptv DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    fecha_calculo TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ptv_empleado
        FOREIGN KEY (empleado_id) REFERENCES empleados(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    UNIQUE KEY uniq_ptv_empleado_anio (empleado_id, anio) 
);

-- ==========================================
-- INSERCION DE DATOS
-- ==========================================
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663

INSERT IGNORE INTO areas (id, nombre, activo) VALUES
    (1, 'Produccion', 1),
    (2, 'Administracion', 1),
    (3, 'Logistica', 1),
    (4, 'Ventas', 1),
    (5, 'Calidad', 1);

<<<<<<< HEAD
INSERT IGNORE INTO empleados (id, nombre, apellido, puesto, telefono, email, area_id, activo, hora_entrada_programada, hora_salida_comida_programada, hora_regreso_comida_programada, hora_salida_programada) VALUES
    (1, 'Carlos', 'Mendez', 'Operador', '555-1001', 'c.mendez@example.com', 1, 1, '09:00:00', '13:00:00', '14:00:00', '18:00:00'),
    (2, 'Laura', 'Vega', 'Contadora', '555-1002', 'l.vega@example.com', 2, 1, '09:00:00', '14:30:00', '15:30:00', '18:00:00'),
    (3, 'Jorge', 'Ruiz', 'Almacenista', '555-1003', 'j.ruiz@example.com', 3, 1, '09:00:00', '13:30:00', '14:30:00', '18:00:00'),
    (4, 'Ana', 'Torres', 'Ejecutiva', '555-1004', 'a.torres@example.com', 4, 1, '09:00:00', '15:00:00', '16:00:00', '18:00:00'),
    (5, 'Miguel', 'Sosa', 'Operador', '555-1005', 'm.sosa@example.com', 1, 1, '09:00:00', '14:00:00', '15:00:00', '18:00:00'),
    (6, 'Patricia', 'Leon', 'Supervisora', '555-1006', 'p.leon@example.com', 5, 1, '09:00:00', '13:45:00', '14:45:00', '18:00:00');
=======
INSERT IGNORE INTO empleados (id, nombre, apellido, puesto, telefono, email, area_id, activo, hora_entrada_programada, hora_salida_comida_programada, hora_regreso_comida_programada, hora_salida_programada, nss, rfc, curp, contacto_emergencia, salario_diario) VALUES
    (1, 'Carlos', 'Mendez', 'Operador', '555-1001', 'c.mendez@jeseretiquetas.com', 1, 1, '09:00:00', '13:00:00', '14:00:00', '18:00:00', '', '', '', '', 450.00),
    (2, 'Laura', 'Vega', 'Contadora', '555-1002', 'l.vega@jeseretiquetas.com', 2, 1, '09:00:00', '14:30:00', '15:30:00', '18:00:00', '', '', '', '', 650.00),
    (3, 'Jorge', 'Ruiz', 'Almacenista', '555-1003', 'j.ruiz@jeseretiquetas.com', 3, 1, '09:00:00', '13:30:00', '14:30:00', '18:00:00', '', '', '', '', 420.00),
    (4, 'Ana', 'Torres', 'Ejecutiva', '555-1004', 'a.torres@jeseretiquetas.com', 4, 1, '09:00:00', '15:00:00', '16:00:00', '18:00:00', '', '', '', '', 720.00),
    (5, 'Miguel', 'Sosa', 'Operador', '555-1005', 'm.sosa@jeseretiquetas.com', 1, 1, '09:00:00', '14:00:00', '15:00:00', '18:00:00', '', '', '', '', 430.00),
    (6, 'Patricia', 'Leon', 'Supervisora', '555-1006', 'p.leon@jeseretiquetas.com', 5, 1, '09:00:00', '13:45:00', '14:45:00', '18:00:00', '', '', '', '', 780.00);

-- AQUI YA ESTA ACTUALIZADA LA TABLA DE USUARIOS PARA SOPORTAR ROLES
INSERT IGNORE INTO usuarios (id, usuario, password, nombre, rol, empleado_id) VALUES
    (1, 'admin', '1234', 'Administrador', 'Admin', NULL),
    (2, 'empleado1', '12345', 'Carlos Mendez', 'Empleado', 1);
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663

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
<<<<<<< HEAD
=======

INSERT IGNORE INTO encuestas (id, titulo, descripcion, fecha_inicio, fecha_fin, activa) VALUES
    (1, 'Encuesta anual de clima laboral', 'Evaluacion del clima y ambiente laboral en la empresa Jeser Etiquetas', DATE_SUB(CURDATE(), INTERVAL 60 DAY), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1);

INSERT IGNORE INTO encuesta_preguntas (id, encuesta_id, numero_pregunta, texto_pregunta, tipo_pregunta, opciones) VALUES
    (1, 1, 1, '¿Cual es tu valoracion general del clima laboral en la empresa?', 'escala', JSON_ARRAY('Muy insatisfecho', 'Insatisfecho', 'Neutral', 'Satisfecho', 'Muy satisfecho')),
    (2, 1, 2, '¿Cuales de estos terminos definen mejor la relacion con tus compañeros?', 'opcion_multiple', JSON_ARRAY('Cooperativa', 'Amigable', 'Profesional', 'Distante', 'Conflictiva')),
    (3, 1, 3, '¿Como definirias la relacion con tus compañeros?', 'opcion_multiple', JSON_ARRAY('Excelente', 'Buena', 'Regular', 'Mala'));

INSERT IGNORE INTO encuesta_respuestas (id, encuesta_id, pregunta_id, empleado_id, respuesta) VALUES
    (1, 1, 1, 1, 'Muy satisfecho'),
    (2, 1, 1, 2, 'Satisfecho'),
    (3, 1, 2, 1, 'Cooperativa'),
    (4, 1, 2, 2, 'Amigable'),
    (5, 1, 3, 1, 'Excelente'),
    (6, 1, 3, 2, 'Buena');
>>>>>>> 32fa7414372f1f1bcfef99fbbd6a61eec5d32663
