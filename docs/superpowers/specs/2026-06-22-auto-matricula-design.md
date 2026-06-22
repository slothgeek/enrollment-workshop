# Diseño: Modo Auto-matrícula por período

**Fecha:** 2026-06-22  
**Plugin:** Enrollment Workshop  
**Versión objetivo:** 1.4.0

---

## Resumen

Agregar un toggle por período de matrícula (`ew_enrollment`) que habilite el modo **auto-matrícula**. En este modo el estudiante puede inscribirse por su cuenta sin necesidad de un encargado/madre que lo haga. La validación de cédula del autorizado sigue funcionando igual — el administrador es responsable de poner la cédula del propio estudiante en el campo `autorizado` de la lista.

---

## Flujo actual (modo estándar)

1. El padre/madre busca al estudiante por nombre o cédula
2. Ingresa su nombre, cédula y email (los del encargado)
3. El backend valida que la cédula del encargado coincida con el campo `autorizado` del estudiante
4. Se crea el registro con los datos del estudiante y del encargado

## Flujo nuevo (modo auto-matrícula)

1. El estudiante busca su propio nombre (los resultados muestran solo el nombre, sin cédula)
2. El campo "Nombre de la Madre" está oculto — se rellena automáticamente en JS con el nombre del estudiante seleccionado
3. El campo "Cédula de la Madre" se renombra a "Cédula del Estudiante" — el estudiante ingresa su propia cédula
4. El estudiante ingresa su email
5. El backend valida la cédula del estudiante contra el campo `autorizado` (sin cambios en lógica)
6. Se crea el registro normalmente — `guardian_name` almacena el nombre del estudiante

---

## Cambios por archivo

### 1. `includes/meta-boxes/class-ew-enrollment-meta-box.php`

- Agregar checkbox **"Modo auto-matrícula"** en el formulario de edición del `ew_enrollment`
- Guardar como meta `_ew_self_enrollment` (valor: `"1"` o `""`)
- Recuperar el valor al renderizar el meta box

### 2. `includes/shortcodes/class-ew-enrollment-button-shortcode.php`

- Leer `_ew_self_enrollment` del post meta del enrollment
- Pasar `$self_enrollment` (bool) al array `$data` del template
- Agregar atributo `data-self-enrollment="1"` al div `.ew-enrollment-wrapper` cuando aplique

### 3. `templates/shortcode/enrollment-button.php`

- El campo **Nombre de la Madre**:
  - Cuando `$self_enrollment === true`: renderizar como `<input type="hidden">` (sin label ni wrapper visible)
  - Cuando es false: comportamiento actual
- El campo **Cédula de la Madre / Cédula del Estudiante**:
  - El label cambia condicionalmente según `$self_enrollment`
- La pantalla de **confirmación**:
  - Omitir la fila "Nombre de la Madre" en modo auto-matrícula
  - Cambiar "Cédula de la Madre" → "Cédula del Estudiante" en el resumen

### 4. `assets/js/frontend.js`

- Al inicializar cada modal, leer `data-self-enrollment` del `.ew-enrollment-wrapper`
- **Resultados del autocomplete**: si `selfEnrollment === true`, renderizar solo el nombre del estudiante (omitir la cédula del label)
- **Al seleccionar un estudiante**: si `selfEnrollment === true`, rellenar automáticamente el campo oculto `guardian_name` con el nombre del estudiante
- **Resumen de confirmación**: omitir la fila del nombre del encargado si `selfEnrollment === true`

### 5. `includes/ajax/class-ew-ajax-handler.php`

- **Sin cambios.** Los campos `guardian_name`, `guardian_cedula` y `guardian_email` siguen llegando con valor desde el frontend. La validación del `autorizado` es idéntica.

---

## Modelo de datos

### Meta nuevo en `ew_enrollment`

| Meta key | Tipo | Valores |
|---|---|---|
| `_ew_self_enrollment` | string | `"1"` (activo) o `""` (inactivo) |

### `ew_registration` (sin cambios de esquema)

En modo auto-matrícula los campos se almacenan así:

| Campo | Valor guardado |
|---|---|
| `_ew_guardian_name` | Nombre del estudiante (auto-rellenado por JS) |
| `_ew_guardian_cedula` | Cédula del estudiante (ingresada por el estudiante) |
| `_ew_guardian_email` | Email del estudiante |

---

## Responsabilidad del administrador

Cuando configure una matrícula en modo auto-matrícula, el administrador **debe poner la cédula del propio estudiante** en la columna `autorizado` de la lista de estudiantes (ya sea manualmente o vía CSV). De lo contrario, la validación fallará y el estudiante no podrá matricularse.

---

## Casos límite

| Caso | Comportamiento |
|---|---|
| `autorizado` vacío en modo auto-matrícula | La validación actual ya permite `autorizado` vacío (no bloquea). El estudiante puede matricularse ingresando cualquier cédula. |
| Enrollment con `_ew_self_enrollment` no definido | Se trata como `false` (modo estándar). Sin cambio de comportamiento. |
| CSV export con registros de auto-matrícula | La columna "Encargado" mostrará el nombre del estudiante. Sin cambio en el formato de exportación. |

---

## Archivos que NO cambian

- `includes/ajax/class-ew-ajax-handler.php` — lógica de validación intacta
- `includes/admin/class-ew-export.php` — exportación CSV sin cambios
- `includes/class-ew-capacity.php` — capacidad sin cambios
- `assets/css/` — no requiere estilos nuevos (el campo oculto usa `type="hidden"`)
