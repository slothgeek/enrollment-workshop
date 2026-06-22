# Enrollment Workshop

Plugin de WordPress para gestionar matrículas de estudiantes en cursos de LearnPress. Los administradores definen períodos de matrícula con listas de estudiantes autorizados y cursos disponibles. Los encargados pueden inscribir estudiantes a través de un formulario en el frontend.

**Versión:** 1.3.1  
**Autor:** Jorge Castrillo · [slothgeek.com](https://www.slothgeek.com)  
**Requiere WordPress:** 5.0+  
**Requiere PHP:** 7.4+  
**Dependencia obligatoria:** Plugin LearnPress activo

---

## Características

- Períodos de matrícula con fecha de inicio y fin
- Lista de estudiantes autorizados por matrícula (importable vía CSV)
- Validación de encargado: la cédula debe coincidir con la persona autorizada del estudiante
- Control de cupos por curso (por matrícula o heredado de LearnPress)
- Búsqueda AJAX de estudiantes con autocompletado (excluye ya matriculados)
- Protección contra matrículas duplicadas con bloqueo a nivel de base de datos
- Correo de confirmación automático al encargado
- Exportación de registros a CSV
- Interfaz de administración en español

---

## Requisitos

- WordPress 5.0 o superior
- PHP 7.4 o superior
- Plugin **LearnPress** instalado y activado

---

## Instalación

1. Copie la carpeta `enrollment-workshop` en `/wp-content/plugins/`.
2. Active el plugin desde **Plugins → Plugins instalados**.
3. Asegúrese de que LearnPress esté activo; de lo contrario, el plugin mostrará un aviso y no se inicializará.

---

## Uso

### 1. Crear una matrícula

Vaya a **Matrículas → Añadir nueva** y complete:

| Campo | Descripción |
|---|---|
| **Título** | Nombre del período de matrícula |
| **Fecha de inicio** | Inicio del período (fecha y hora) |
| **Fecha de fin** | Cierre del período (fecha y hora) |
| **Cursos de LearnPress** | Marque los cursos disponibles; opcionalmente defina un cupo por curso |
| **Estudiantes habilitados** | Lista de estudiantes con nombre, cédula y cédula del autorizado |

Si el cupo de un curso se deja vacío, se utiliza el cupo definido en LearnPress (`_lp_max_students`). Un cupo de 0 en LearnPress equivale a ilimitado.

### 2. Importar estudiantes desde CSV

El archivo CSV debe tener **3 columnas** en este orden:

```
Nombre, Cédula, Cédula Autorizado
```

En la interfaz de administración puede elegir si el archivo tiene encabezado y si desea reemplazar la lista existente o agregar a ella.

### 3. Colocar el shortcode en una página de curso

Después de guardar la matrícula, copie el shortcode del panel lateral y péguelo en la página del curso de LearnPress correspondiente:

```
[ew_enrollment_button enrollment_id="123"]
```

El shortcode solo funciona en páginas de tipo `lp_course`. Si el curso no está habilitado en la matrícula, no se mostrará el botón (solo administradores verán el mensaje de error).

### 4. Proceso de matrícula (frontend)

1. El visitante hace clic en el botón de matrícula.
2. Busca al estudiante por nombre o cédula en el campo de autocompletado.
3. Completa los datos del encargado (nombre, cédula, email).
4. El sistema valida:
   - Período de matrícula activo
   - Estudiante habilitado y no matriculado previamente
   - Cédula del encargado coincide con la cédula autorizada del estudiante
   - Cupos disponibles en el curso
5. Se crea el registro y se envía un correo de confirmación al encargado.

### 5. Exportar registros

Vaya a **Matrículas → Exportar CSV**. Puede filtrar por matrícula o exportar todos los registros. El archivo incluye:

- Estudiante y cédula
- Curso y matrícula
- Encargado, cédula y email del encargado
- Fecha de registro

---

## Shortcode

### `[ew_enrollment_button]`

| Atributo | Tipo | Requerido | Descripción |
|---|---|---|---|
| `enrollment_id` | entero | Sí | ID del post `ew_enrollment` |

---

## Personalización

### Plantilla del botón/modal

Para sobrescribir la plantilla del frontend, copie el archivo del plugin a su tema:

```
enrollment-workshop/templates/shortcode/enrollment-button.php
→ wp-content/themes/su-tema/enrollment-workshop/shortcode/enrollment-button.php
```

### Plantilla del correo de confirmación

```
enrollment-workshop/templates/email/enrollment-confirmation.php
→ wp-content/themes/su-tema/enrollment-workshop/email/enrollment-confirmation.php
```

### Filtros disponibles

| Filtro | Descripción |
|---|---|
| `ew_confirmation_email_args` | Modifica los argumentos del correo de confirmación (`to`, `subject`, `message`, `headers`) |
| `ew_email_template_path` | Cambia la ruta de la plantilla del correo |

---

## Estructura del plugin

```
enrollment-workshop/
├── enrollment-workshop.php              # Punto de entrada, constantes, hooks de activación
├── includes/
│   ├── class-ew-loader.php              # Inicialización de todos los componentes
│   ├── class-ew-capacity.php            # Cálculo y caché de cupos disponibles
│   ├── post-types/
│   │   ├── class-ew-enrollment-cpt.php  # CPT ew_enrollment
│   │   └── class-ew-student-registration-cpt.php  # CPT ew_registration
│   ├── meta-boxes/
│   │   ├── class-ew-enrollment-meta-box.php     # Interfaz admin de matrículas
│   │   └── class-ew-registration-meta-box.php   # Interfaz admin de registros
│   ├── shortcodes/
│   │   └── class-ew-enrollment-button-shortcode.php
│   ├── ajax/
│   │   └── class-ew-ajax-handler.php    # Envío de formulario y búsqueda de estudiantes
│   └── admin/
│       └── class-ew-export.php          # Exportación CSV
├── templates/
│   ├── shortcode/enrollment-button.php  # Botón y modal del frontend
│   └── email/enrollment-confirmation.php
└── assets/
    ├── js/admin.js      # Importación CSV y repeater de estudiantes
    ├── js/frontend.js   # Modal, búsqueda AJAX y envío de formulario
    ├── css/admin.css
    └── css/frontend.css
```

---

## Meta fields

### `ew_enrollment`

| Meta key | Tipo | Descripción |
|---|---|---|
| `_ew_start_date` | string | Fecha/hora de inicio (`Y-m-d H:i`) |
| `_ew_end_date` | string | Fecha/hora de fin (`Y-m-d H:i`) |
| `_ew_students` | array | `[{name, cedula, autorizado}]` |
| `_ew_courses` | array | IDs de cursos LearnPress habilitados |
| `_ew_course_quotas` | array | `[course_id => quota]` – cupos por curso |

### `ew_registration`

| Meta key | Tipo | Descripción |
|---|---|---|
| `_ew_enrollment_id` | int | ID de la matrícula asociada |
| `_ew_course_id` | int | ID del curso LearnPress |
| `_ew_student_name` | string | Nombre del estudiante |
| `_ew_student_cedula` | string | Cédula del estudiante |
| `_ew_guardian_name` | string | Nombre del encargado |
| `_ew_guardian_cedula` | string | Cédula del encargado |
| `_ew_guardian_email` | string | Email del encargado |
| `_ew_registration_date` | string | Timestamp del registro (`Y-m-d H:i:s`) |

---

## Acciones AJAX

| Acción | Acceso | Descripción |
|---|---|---|
| `ew_submit_enrollment` | Público | Procesa el envío del formulario de matrícula |
| `ew_search_students` | Público | Búsqueda de estudiantes con autocompletado |
| `ew_refresh_nonce` | Público | Renueva el nonce para formularios de larga duración |

---

## Notas técnicas

- **Bloqueo contra duplicados:** Se usa `GET_LOCK` de MySQL durante el proceso de inscripción para evitar matrículas duplicadas bajo carga concurrente.
- **Caché:** Los conteos de cupos y la lista de cédulas registradas se almacenan en transients de WordPress (TTL: 5 minutos) y se invalidan automáticamente tras cada matrícula exitosa.
- **Índice de base de datos:** Al activar el plugin se crea un índice en `wp_postmeta` sobre las claves `_ew_enrollment_id` y `_ew_student_cedula` para mejorar el rendimiento de las consultas.
- **Correo asíncrono:** El correo de confirmación se envía a través de WP-Cron para no bloquear la respuesta al usuario.
- **Exportación en lotes:** El CSV se genera en lotes de 100 registros para evitar agotamiento de memoria en sitios con muchas inscripciones.
