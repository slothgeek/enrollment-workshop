# Auto-matrícula por período — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Agregar un toggle por `ew_enrollment` que habilite modo auto-matrícula, ocultando los campos del encargado y permitiendo que el estudiante se inscriba con su propia cédula.

**Architecture:** El flag `_ew_self_enrollment` se almacena en post meta del enrollment. El shortcode lo lee y lo pasa al template vía `$data` y `data-self-enrollment` en el wrapper HTML. El JS lee ese atributo y adapta el formulario en el cliente. El backend AJAX no cambia.

**Tech Stack:** PHP 7.4+, WordPress 5.0+, jQuery (ya incluido por WordPress)

## Global Constraints

- Prefijo de clases: `EW_`
- Prefijo de meta keys: `_ew_`
- Text domain: `enrollment-workshop`
- Todas las cadenas de usuario en español
- Sin cambios al backend AJAX (`class-ew-ajax-handler.php`)
- El campo `guardian_name` en modo auto-matrícula debe almacenar el nombre del estudiante (auto-rellenado por JS)

---

## Mapa de archivos

| Archivo | Acción | Cambio |
|---|---|---|
| `includes/meta-boxes/class-ew-enrollment-meta-box.php` | Modificar | Checkbox `_ew_self_enrollment` en admin |
| `includes/shortcodes/class-ew-enrollment-button-shortcode.php` | Modificar | Leer flag y pasarlo al template |
| `templates/shortcode/enrollment-button.php` | Modificar | Labels y campos condicionales |
| `assets/js/frontend.js` | Modificar | Ocultar cédula en resultados, auto-rellenar guardian_name |

---

### Task 1: Meta field `_ew_self_enrollment` en el admin

**Files:**
- Modify: `includes/meta-boxes/class-ew-enrollment-meta-box.php`

**Interfaces:**
- Produces: meta key `_ew_self_enrollment` guardado como `"1"` o `""` en `wp_postmeta`

- [ ] **Step 1: Agregar lectura del meta al inicio de `render_meta_box`**

Localizar el bloque de variables al inicio de `render_meta_box` (línea ~65) y agregar la línea marcada con `+`:

```php
$start_date = get_post_meta( $post->ID, '_ew_start_date', true );
$end_date   = get_post_meta( $post->ID, '_ew_end_date', true );
$students   = get_post_meta( $post->ID, '_ew_students', true );
$courses    = get_post_meta( $post->ID, '_ew_courses', true );
$quotas     = get_post_meta( $post->ID, '_ew_course_quotas', true );
$self_enrollment = get_post_meta( $post->ID, '_ew_self_enrollment', true ); // +
```

- [ ] **Step 2: Agregar el checkbox al formulario en `render_meta_box`**

Insertar este bloque inmediatamente después del campo `ew_end_date` (buscar el `</div>` que cierra `ew_field` de `ew_end_date`) y antes del campo de cursos:

```php
<div class="ew-field">
    <label>
        <input type="checkbox" name="ew_self_enrollment" value="1" <?php checked( $self_enrollment, '1' ); ?> />
        <?php esc_html_e( 'Modo auto-matrícula', 'enrollment-workshop' ); ?>
    </label>
    <p class="description">
        <?php esc_html_e( 'El estudiante se matricula por su cuenta. Asegúrese de registrar la cédula del estudiante en el campo "Autorizado" de la lista.', 'enrollment-workshop' ); ?>
    </p>
</div>
```

- [ ] **Step 3: Guardar el campo en `save_meta_box`**

Localizar el bloque donde se guardan los cursos (`update_post_meta( $post_id, '_ew_courses'`) en `save_meta_box` y agregar después:

```php
$self_enrollment = isset( $_POST['ew_self_enrollment'] ) ? '1' : '';
update_post_meta( $post_id, '_ew_self_enrollment', $self_enrollment );
```

- [ ] **Step 4: Verificar manualmente**

1. Ir a WordPress Admin → Matrículas → editar cualquier matrícula
2. Confirmar que aparece el checkbox "Modo auto-matrícula" debajo del campo Fecha de Fin
3. Activar el checkbox y guardar
4. Recargar la página y confirmar que el checkbox sigue marcado
5. Desactivar y guardar — confirmar que queda desmarcado

- [ ] **Step 5: Commit**

```bash
git add includes/meta-boxes/class-ew-enrollment-meta-box.php
git commit -m "feat: add _ew_self_enrollment toggle to enrollment meta box"
```

---

### Task 2: Leer el flag en el shortcode y pasarlo al template

**Files:**
- Modify: `includes/shortcodes/class-ew-enrollment-button-shortcode.php`

**Interfaces:**
- Consumes: meta `_ew_self_enrollment` definido en Task 1
- Produces: variable `$self_enrollment` (bool) en el template; atributo `data-self-enrollment="1"` en `.ew-enrollment-wrapper`

- [ ] **Step 1: Leer el meta en `render_shortcode`**

En `render_shortcode`, localizar el bloque donde se leen los metas del enrollment (buscar `update_meta_cache`). Agregar después de esa llamada, junto a las lecturas de `$start_date`, `$end_date`, etc.:

```php
$self_enrollment = get_post_meta( $enrollment_id, '_ew_self_enrollment', true ) === '1';
```

- [ ] **Step 2: Agregar `self_enrollment` al array `$data`**

Localizar el array `$data` que se pasa a `load_template` y agregar la clave:

```php
$data = array(
    'enrollment_id'   => $enrollment_id,
    'enrollment_name' => $enrollment->post_title,
    'course_id'       => $course_id,
    'course_name'     => get_the_title( $course_id ),
    'students'        => $students,
    'is_active'       => $is_active,
    'inactive_reason' => $inactive_reason,
    'capacity'        => $capacity_info,
    'self_enrollment' => $self_enrollment, // +
);
```

- [ ] **Step 3: Verificar que `load_template` ya hace `extract($data)`**

Confirmar que `load_template` en este mismo archivo contiene `extract( $data )` antes del `include`. Si no lo tuviese, agregarlo. El código actual ya lo tiene — este step es solo verificación.

- [ ] **Step 4: Verificar manualmente**

1. Agregar `<?php var_dump($self_enrollment); ?>` temporalmente al inicio del template `enrollment-button.php`
2. Abrir una página de curso con el shortcode de una matrícula marcada como auto-matrícula → debe mostrar `bool(true)`
3. Probar con una matrícula sin el flag → debe mostrar `bool(false)`
4. Quitar el `var_dump` antes de continuar

- [ ] **Step 5: Commit**

```bash
git add includes/shortcodes/class-ew-enrollment-button-shortcode.php
git commit -m "feat: pass self_enrollment flag from shortcode to template"
```

---

### Task 3: Adaptar el template del modal

**Files:**
- Modify: `templates/shortcode/enrollment-button.php`

**Interfaces:**
- Consumes: `$self_enrollment` (bool) de Task 2; `$enrollment_id` (int) ya existente
- Produces: HTML del modal con campos condicionales según modo

- [ ] **Step 1: Agregar `data-self-enrollment` al wrapper**

Localizar la apertura del div `.ew-enrollment-wrapper` (línea ~26) y agregar el atributo condicional:

```php
<div class="ew-enrollment-wrapper"
    data-enrollment-id="<?php echo esc_attr($enrollment_id); ?>"
    data-course-id="<?php echo esc_attr($course_id); ?>"
    <?php if ($self_enrollment): ?>data-self-enrollment="1"<?php endif; ?>>
```

- [ ] **Step 2: Hacer condicional el campo "Nombre de la Madre"**

Localizar el bloque del campo `guardian_name` (~líneas 108-115) y reemplazarlo completo:

```php
<?php if ($self_enrollment): ?>
    <input type="hidden" name="guardian_name"
        id="ew-guardian-name-<?php echo esc_attr($enrollment_id); ?>" />
<?php else: ?>
    <div class="ew-form-field">
        <label for="ew-guardian-name-<?php echo esc_attr($enrollment_id); ?>">
            <?php esc_html_e('Nombre de la Madre', 'enrollment-workshop'); ?> <span class="required">*</span>
        </label>
        <input type="text" name="guardian_name"
            id="ew-guardian-name-<?php echo esc_attr($enrollment_id); ?>" required />
    </div>
<?php endif; ?>
```

- [ ] **Step 3: Cambiar label del campo "Cédula de la Madre"**

Localizar el label del campo `guardian_cedula` (~línea 119) y reemplazarlo:

```php
<label for="ew-guardian-cedula-<?php echo esc_attr($enrollment_id); ?>">
    <?php echo $self_enrollment
        ? esc_html__('Cédula del Estudiante', 'enrollment-workshop')
        : esc_html__('Cédula de la Madre', 'enrollment-workshop'); ?>
    <span class="required">*</span>
</label>
```

- [ ] **Step 4: Adaptar el paso de confirmación — fila "Nombre de la Madre"**

Localizar la lista `ew-confirmation-summary` (~línea 166). Envolver la fila del nombre del encargado en condicional:

```php
<ul class="ew-confirmation-summary">
    <li>
        <strong><?php esc_html_e('Estudiante:', 'enrollment-workshop'); ?></strong>
        <span class="ew-summary-student"></span>
    </li>
    <li>
        <strong><?php esc_html_e('Taller:', 'enrollment-workshop'); ?></strong>
        <span class="ew-summary-enrollment"><?php echo esc_html($course_name); ?></span>
    </li>
    <?php if (!$self_enrollment): ?>
    <li>
        <strong><?php esc_html_e('Nombre de la Madre:', 'enrollment-workshop'); ?></strong>
        <span class="ew-summary-guardian-name"></span>
    </li>
    <?php endif; ?>
    <li>
        <strong><?php echo $self_enrollment
            ? esc_html__('Cédula del Estudiante:', 'enrollment-workshop')
            : esc_html__('Cédula de la Madre:', 'enrollment-workshop'); ?></strong>
        <span class="ew-summary-guardian-cedula"></span>
    </li>
    <li>
        <strong><?php esc_html_e('Correo electrónico:', 'enrollment-workshop'); ?></strong>
        <span class="ew-summary-guardian-email"></span>
    </li>
</ul>
```

- [ ] **Step 5: Verificar manualmente**

1. Abrir la página de un curso con shortcode de una matrícula en modo **auto-matrícula**:
   - El botón "Matricular Estudiante" abre el modal
   - El modal NO muestra el campo "Nombre de la Madre"
   - El campo de cédula dice "Cédula del Estudiante"
   - El código fuente del wrapper tiene `data-self-enrollment="1"`
2. Abrir la misma página con shortcode de una matrícula en modo **estándar**:
   - El modal muestra el campo "Nombre de la Madre" normalmente
   - El campo de cédula dice "Cédula de la Madre"

- [ ] **Step 6: Commit**

```bash
git add templates/shortcode/enrollment-button.php
git commit -m "feat: conditional guardian fields in enrollment modal for self-enrollment mode"
```

---

### Task 4: Adaptar el JavaScript del frontend

**Files:**
- Modify: `assets/js/frontend.js`

**Interfaces:**
- Consumes: `data-self-enrollment="1"` en `.ew-enrollment-wrapper` (Task 3)
- Produces: comportamiento JS adaptado — sin cédula en resultados de búsqueda, auto-relleno de `guardian_name`

- [ ] **Step 1: Ocultar cédula en resultados del autocomplete**

Localizar el método `renderResults` y reemplazarlo completo:

```javascript
renderResults: function($results, students) {
    if (students.length === 0) {
        $results.html('<div class="ew-student-results-empty">' + ew_ajax.strings.no_results + '</div>');
        return;
    }

    var selfEnrollment = $results.closest('.ew-enrollment-wrapper').data('self-enrollment') === 1;
    var html = '';

    students.forEach(function(student) {
        html += '<div class="ew-student-result-item" data-cedula="' + EWStudentSearch.escapeHtml(student.cedula) + '" data-name="' + EWStudentSearch.escapeHtml(student.name) + '">';
        html += '<span class="ew-student-name">' + EWStudentSearch.escapeHtml(student.name) + '</span>';
        if (!selfEnrollment) {
            html += '<span class="ew-student-cedula">(' + EWStudentSearch.escapeHtml(student.cedula) + ')</span>';
        }
        html += '</div>';
    });

    $results.html(html);
    this.highlightedIndex = -1;
},
```

- [ ] **Step 2: Auto-rellenar `guardian_name` al seleccionar un estudiante**

Localizar el método `selectStudent`. Agregar el bloque marcado con `// +` justo después de que `$hiddenInput.val(cedula)` establece la cédula del estudiante:

```javascript
selectStudent: function(e) {
    var $item = $(e.currentTarget);
    var $field = $item.closest('.ew-student-search-field');
    var $results = $field.find('.ew-student-results');
    var $hiddenInput = $field.find('input[name="student_cedula"]');
    var $searchInput = $field.find('.ew-student-search');
    var $selected = $field.find('.ew-student-selected');

    var cedula = $item.data('cedula');
    var name = $item.data('name');

    $hiddenInput.val(cedula);

    // Auto-fill guardian_name with student name in self-enrollment mode // +
    var $wrapper = $field.closest('.ew-enrollment-wrapper');          // +
    if ($wrapper.data('self-enrollment') === 1) {                     // +
        $wrapper.find('[name="guardian_name"]').val(name);            // +
    }                                                                  // +

    $selected.html(
        '<span class="ew-selected-name">' + this.escapeHtml(name) + ' (' + this.escapeHtml(cedula) + ')</span>' +
        '<button type="button" class="ew-clear-student" aria-label="' + ew_ajax.strings.clear + '">&times;</button>'
    );
    $selected.addClass('ew-active');
    $field.addClass('ew-has-selection');
    $results.removeClass('ew-active');
    $searchInput.val('');
    this.highlightedIndex = -1;
},
```

- [ ] **Step 3: Limpiar `guardian_name` al quitar la selección del estudiante**

Localizar el método `clearStudent` y agregar el bloque marcado con `// +` después de limpiar `$hiddenInput`:

```javascript
clearStudent: function(e) {
    e.preventDefault();

    var $field = $(e.target).closest('.ew-student-search-field');
    var $hiddenInput = $field.find('input[name="student_cedula"]');
    var $searchInput = $field.find('.ew-student-search');
    var $selected = $field.find('.ew-student-selected');

    $hiddenInput.val('');

    // Clear auto-filled guardian_name in self-enrollment mode // +
    var $wrapper = $field.closest('.ew-enrollment-wrapper');    // +
    if ($wrapper.data('self-enrollment') === 1) {               // +
        $wrapper.find('[name="guardian_name"]').val('');        // +
    }                                                            // +

    $selected.removeClass('ew-active').empty();
    $field.removeClass('ew-has-selection');
    $searchInput.focus();
},
```

- [ ] **Step 4: Verificar manualmente — búsqueda en modo auto-matrícula**

1. Abrir la página de curso con matrícula en modo auto-matrícula
2. Abrir el modal y escribir un nombre en el buscador → presionar "Buscar"
3. Confirmar que los resultados muestran **solo el nombre**, sin la cédula entre paréntesis
4. Seleccionar un estudiante
5. Abrir DevTools → Elements y confirmar que el campo `guardian_name` (hidden) tiene el nombre del estudiante como valor
6. Presionar "×" para quitar la selección → confirmar que `guardian_name` vuelve a estar vacío

- [ ] **Step 5: Verificar manualmente — flujo de confirmación completo**

1. En modo auto-matrícula: seleccionar estudiante, ingresar cédula del estudiante y email, enviar
2. En el paso de confirmación verificar que:
   - No aparece la fila "Nombre de la Madre"
   - La fila de cédula dice "Cédula del Estudiante"
3. Confirmar el envío → el registro debe crearse exitosamente
4. En el backend (Admin → Registros) verificar que `guardian_name` almacenó el nombre del estudiante

- [ ] **Step 6: Verificar modo estándar no regresiona**

1. Abrir la página de curso con una matrícula **sin** el flag auto-matrícula
2. Confirmar que:
   - El campo "Nombre de la Madre" aparece normalmente
   - Los resultados de búsqueda muestran nombre + cédula entre paréntesis
   - La pantalla de confirmación muestra todas las filas con los labels originales
3. Completar una matrícula estándar de punta a punta para confirmar que no hay regresión

- [ ] **Step 7: Commit**

```bash
git add assets/js/frontend.js
git commit -m "feat: adapt student search and guardian_name auto-fill for self-enrollment mode"
```
