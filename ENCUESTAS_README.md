# 📋 GESTIÓN DE ENCUESTAS LABORALES - GUÍA DE IMPLEMENTACIÓN

## ✅ ARCHIVOS CREADOS Y MODIFICADOS

### 1. **Archivos Nuevos**
- ✨ `encuestas.php` - Panel principal de gestión de encuestas
- ✨ `responder_encuesta.php` - Interfaz para empleados responder encuestas

### 2. **Archivos Modificados**
- 🔧 `recursoshumanos.sql` - Agregadas 3 tablas nuevas (encuestas, encuesta_preguntas, encuesta_respuestas)
- 🔧 `componentes/menu.php` - Enlace agregado al menú lateral
- 🔧 `css/estilos.css` - Estilos completos para encuestas

---

## 📊 ESTRUCTURA DE LA BASE DE DATOS

### Tabla: `encuestas`
```
id (PRIMARY KEY)
titulo (VARCHAR 255)
descripcion (TEXT)
fecha_inicio (DATE)
fecha_fin (DATE)
activa (TINYINT)
fecha_creacion (TIMESTAMP)
```

### Tabla: `encuesta_preguntas`
```
id (PRIMARY KEY)
encuesta_id (FK → encuestas)
numero_pregunta (INT)
texto_pregunta (TEXT)
tipo_pregunta (ENUM: texto, opcion_multiple, escala, si_no)
opciones (JSON)
activa (TINYINT)
```

### Tabla: `encuesta_respuestas`
```
id (PRIMARY KEY)
encuesta_id (FK → encuestas)
pregunta_id (FK → encuesta_preguntas)
empleado_id (FK → empleados)
respuesta (TEXT)
fecha_respuesta (TIMESTAMP)
```

---

## 🎯 FUNCIONALIDADES

### Panel de Gestión (encuestas.php)
✅ **Listado de encuestas** con estado (Activa/Cerrada)
✅ **Crear nueva encuesta** con modal
✅ **Ver detalles de encuesta** con:
   - Estadísticas generales (total personas, respondidos, pendientes)
   - Gráfico circular (Donut) de respondidos vs pendientes
   - Gráfico de barras del volumen de respuestas por mes
   - Listado expandible de preguntas
   - Tabla detallada de respuestas por pregunta
✅ **Búsqueda en vivo** de encuestas

### Formulario de Respuesta (responder_encuesta.php)
✅ **4 tipos de preguntas**:
   - Texto libre (textarea)
   - Opción múltiple (radio buttons)
   - Escala de Likert (1-5)
   - Sí/No

✅ **Respuestas previas** se cargan automáticamente
✅ **Actualización** de respuestas existentes
✅ **Validación** de formulario

---

## 🚀 CÓMO USAR

### 1. **Crear una Encuesta**
1. Ir a "Encuestas" en el menú lateral
2. Hacer clic en "Nueva encuesta"
3. Completar:
   - Título (ej: "Encuesta de Clima Laboral 2024")
   - Descripción (propósito)
   - Fecha de inicio
   - Fecha de fin
4. Guardar

### 2. **Ver Estadísticas**
1. Hacer clic en "Ver detalles" en la encuesta
2. Se mostrarán:
   - Cards de estadísticas (personas, respondidas, pendientes)
   - Gráficos interactivos
   - Lista de preguntas con contador de respuestas

### 3. **Responder Encuesta** (como empleado)
1. Ir a `responder_encuesta.php?id=[encuesta_id]`
2. Completar todas las preguntas
3. Hacer clic en "Enviar respuestas"
4. Las respuestas se guardan y pueden ser actualizadas

### 4. **Ver Respuestas**
1. En el panel de gestión, hacer clic en una pregunta
2. Se expande mostrando tabla con:
   - Nombre del empleado
   - Área
   - Respuesta dada
   - Fecha/hora

---

## 🎨 DISEÑO Y ESTILOS

- Sigue el mismo diseño del proyecto (colores azul, verde, naranja)
- Responsive (se adapta a móviles)
- Cards con hover effects
- Gráficos interactivos con Chart.js
- Modales animados
- Búsqueda en vivo

---

## 📚 GRÁFICOS DISPONIBLES

### 1. **Donut Chart** (Respondidos)
- Muestra porcentaje de encuestas respondidas
- Código del porcentaje en el centro
- Colores azul (respondieron) y gris (pendiente)

### 2. **Bar Chart** (Volumen)
- Volumen de respuestas por mes
- Barras azules con bordes redondeados
- Eje Y con escala automática

---

## ⚙️ CONFIGURACIÓN REQUERIDA

### En el archivo `app.php`
Asegúrate de tener estas funciones (ya existen):
- `query_one()` - consulta que retorna un registro
- `query_all()` - consulta que retorna múltiples registros
- `execute_query()` - ejecuta INSERT/UPDATE/DELETE
- `set_flash()` - establece mensajes de sesión

### Dependencias Externas
- **Chart.js** (cargado vía CDN): gráficos interactivos
- **MySQL 5.7+**: para funcionalidad JSON

---

## 🔐 SEGURIDAD

✅ **Protección**:
- Requiere login (`require_login()`)
- Validación de entrada de datos
- Prepared statements (protección contra SQL Injection)
- Escapado de HTML (función `h()`)

⚠️ **Nota**: Implementar control de permisos (solo admin puede ver todas las respuestas)

---

## 🐛 SOLUCIÓN DE PROBLEMAS

### "La encuesta no existe"
→ Verificar que el ID de encuesta es correcto

### Gráficos no se muestran
→ Verificar que Chart.js carga correctamente (abrir F12 Consola)

### Respuestas no se guardan
→ Verificar que `empleado_id` está en la sesión

### Tabla vacía de respuestas
→ Los empleados deben responder la encuesta primero

---

## 📝 NOTAS IMPORTANTES

1. Las fechas deben estar en formato Y-m-d (2024-12-31)
2. El campo `empleado_id` debe existir en la sesión para responder
3. Las encuestas se marcan como "Cerrada" cuando pasa la fecha_fin
4. Las respuestas son únicas por empleado + pregunta (no se puede responder 2 veces)

---

## 📞 SOPORTE

Archivo de referencia: `/memories/session/encuestas_laborales.md`

---

**Versión**: 1.0  
**Fecha**: 2024  
**Sistema**: Jeser Etiquetas RRHH
