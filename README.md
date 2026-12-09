# Sistema de Gestión de Recursos Humanos

Aplicación web en **PHP + MySQL** para administrar empleados, áreas, asistencias, comisiones y nómina, con un panel de indicadores.

> 📸 *Agrega aquí una captura del dashboard: `docs/dashboard.png`*

## Características

- Inicio de sesión con contraseñas **hasheadas** (`password_hash` / `password_verify`) y regeneración de sesión.
- CRUD de **empleados** y **áreas**.
- **Asistencias** con motor de reglas: tolerancia de entrada, tolerancia en comida, máximo de comida y tiempo extra. Clasifica cada registro como *Presente*, *Tardanza* o *Ausente*.
- **Reportes automáticos** generados a partir de incidencias de asistencia, además de reportes manuales.
- **Comisiones** por empleado.
- **Nómina semanal** calculada con el salario diario, las asistencias y las comisiones.
- Consultas con **sentencias preparadas (mysqli)** contra inyección SQL y salida escapada contra XSS.

## Tecnologías

PHP 8 · MySQL / MariaDB · mysqli · HTML5 · CSS3 · JavaScript

## Estructura

```
├── index.php            # Dashboard
├── login.php / logout.php
├── empleados.php  areas.php  asistencias.php
├── comisiones.php  nominas.php  reportes.php
├── app.php              # Lógica de negocio y helpers (reglas de asistencia, consultas)
├── db.connect.php       # Conexión (variables de entorno)
├── componentes/         # header, menú, footer, mensajes flash
├── css/  main.js
└── recursoshumanos.sql  # Esquema + datos de prueba
```

## Instalación (XAMPP, Windows)

1. Instala [XAMPP](https://www.apachefriends.org/) e inicia **Apache** y **MySQL**.
2. Copia esta carpeta a `C:\xampp\htdocs\sistema-rrhh`.
3. Abre `http://localhost/phpmyadmin` → pestaña **Importar** → selecciona `recursoshumanos.sql`.
4. (Opcional) Si tu MySQL tiene usuario/contraseña, define `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` (ver `.env.example`). Por defecto usa `root` sin contraseña.
5. Entra a `http://localhost/sistema-rrhh/login.php`.

**Usuario de prueba:** `admin` · **Contraseña:** `admin123` (solo demo; cámbiala en cualquier uso real).

Los datos incluidos son ficticios.

## Para generar otro hash de contraseña

```php
<?php echo password_hash('tu_contraseña', PASSWORD_DEFAULT);
```
y actualízalo en la tabla `usuarios`.

## Mejoras futuras

- Protección CSRF en formularios.
- Roles y permisos por usuario.
- Pruebas automatizadas y exportación de nómina a PDF/Excel.

## Autor

**Jonathan Morales Jasso** · Ingeniería en Computación, UAEMéx
[LinkedIn](https://www.linkedin.com/in/jonathan-morales-jasso-7479a7260) · moralesjassoj@gmail.com

Licencia MIT.
