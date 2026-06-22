<?php
/**
 * Enrollment Button Template
 *
 * @var int    $enrollment_id
 * @var string $enrollment_name
 * @var int    $course_id
 * @var string $course_name
 * @var array  $students
 * @var bool   $is_active
 * @var string $inactive_reason
 * @var array  $capacity {
 *     @type int      $max_students   Maximum students allowed (0 = unlimited)
 *     @type int      $registered     Number of registered students
 *     @type int|null $available      Available spots (null = unlimited)
 *     @type bool     $is_unlimited   Whether spots are unlimited
 *     @type bool     $has_spots      Whether there are available spots
 * }
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="ew-enrollment-wrapper" data-enrollment-id="<?php echo esc_attr($enrollment_id); ?>"
    data-course-id="<?php echo esc_attr($course_id); ?>"
    <?php if ($self_enrollment): ?>data-self-enrollment="1"<?php endif; ?>>
    <div>
        <h2 style="font-size: 20px;font-weight: 600;"><?php echo esc_html($enrollment_name) ?></h2>
    </div>
    <?php if (!$capacity['is_unlimited']):
        $capacity_class = 'ew-capacity-info';
        if ($capacity['available'] === 0) {
            $capacity_class .= ' ew-no-capacity';
        } elseif ($capacity['available'] <= 3) {
            $capacity_class .= ' ew-low-capacity';
        }
        ?>
        <p class="<?php echo esc_attr($capacity_class); ?>">
            <?php
            printf(
                /* translators: %1$d: available spots, %2$d: max students */
                esc_html__('Cupos disponibles: %1$d de %2$d', 'enrollment-workshop'),
                $capacity['available'],
                $capacity['max_students']
            );
            ?>
        </p>
    <?php endif; ?>

    <?php if ($is_active): ?>
        <button type="button" class="ew-enrollment-button" id="ew-open-modal-<?php echo esc_attr($enrollment_id); ?>">
            <?php esc_html_e('Matricular Estudiante', 'enrollment-workshop'); ?>
        </button>
    <?php else: ?>
        <button type="button" class="ew-enrollment-button ew-disabled" disabled>
            <?php esc_html_e('Matricular Estudiante', 'enrollment-workshop'); ?>
        </button>
        <p class="ew-inactive-message"><?php echo esc_html($inactive_reason); ?></p>
    <?php endif; ?>

    <?php if ($is_active): ?>
        <!-- Modal -->
        <div class="ew-modal" id="ew-modal-<?php echo esc_attr($enrollment_id); ?>">
            <div class="ew-modal-overlay"></div>
            <div class="ew-modal-content">
                <button type="button" class="ew-modal-close"
                    aria-label="<?php esc_attr_e('Cerrar', 'enrollment-workshop'); ?>">&times;</button>

                <h2><?php esc_html_e('Formulario de Matrícula', 'enrollment-workshop'); ?></h2>
                <p class="ew-enrollment-info"><?php echo esc_html($enrollment_name); ?></p>

                <form class="ew-enrollment-form" id="ew-form-<?php echo esc_attr($enrollment_id); ?>">
                    <input type="hidden" name="enrollment_id" value="<?php echo esc_attr($enrollment_id); ?>" />
                    <input type="hidden" name="course_id" value="<?php echo esc_attr($course_id); ?>" />

                    <div class="ew-form-main-step">
                        <div class="ew-form-field ew-student-search-field">
                            <label for="ew-student-search-<?php echo esc_attr($enrollment_id); ?>">
                                <?php esc_html_e('Estudiante', 'enrollment-workshop'); ?> <span class="required">*</span>
                            </label>
                            <div class="ew-student-search-input-wrapper">
                                <input type="text" id="ew-student-search-<?php echo esc_attr($enrollment_id); ?>"
                                    class="ew-student-search"
                                    placeholder="<?php esc_attr_e('Escriba el nombre o cédula del estudiante...', 'enrollment-workshop'); ?>"
                                    autocomplete="off" />
                                <button type="button" class="ew-search-button"
                                    aria-label="<?php esc_attr_e('Buscar estudiante', 'enrollment-workshop'); ?>">
                                    <?php esc_html_e('Buscar', 'enrollment-workshop'); ?>
                                </button>
                            </div>
                            <input type="hidden" name="student_cedula"
                                id="ew-student-cedula-<?php echo esc_attr($enrollment_id); ?>" required />
                            <div class="ew-student-results" id="ew-student-results-<?php echo esc_attr($enrollment_id); ?>">
                            </div>
                            <div class="ew-student-selected"
                                id="ew-student-selected-<?php echo esc_attr($enrollment_id); ?>"></div>
                            <div class="ew-student-search-info">
                                <ul>
                                    <li><?php esc_html_e('Para buscar un estudiante, ingrese su nombre y presione el botón "Buscar".', 'enrollment-workshop'); ?>
                                    </li>
                                    <li><?php esc_html_e('Si el estudiante no aparece en la lista, es porque ya ha sido matriculado.', 'enrollment-workshop'); ?>
                                    </li>
                                </ul>
                            </div>
                        </div>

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

                        <div class="ew-form-field">
                            <label for="ew-guardian-cedula-<?php echo esc_attr($enrollment_id); ?>">
                                <?php echo $self_enrollment
                                    ? esc_html__('Cédula del Estudiante', 'enrollment-workshop')
                                    : esc_html__('Cédula de la Madre', 'enrollment-workshop'); ?>
                                <span class="required">*</span>
                            </label>
                            <input type="text" name="guardian_cedula"
                                id="ew-guardian-cedula-<?php echo esc_attr($enrollment_id); ?>" required />
                        </div>

                        <div class="ew-form-field">
                            <label for="ew-guardian-email-<?php echo esc_attr($enrollment_id); ?>">
                                <?php esc_html_e('Correo electrónico', 'enrollment-workshop'); ?> <span
                                    class="required">*</span>
                            </label>
                            <input type="email" name="guardian_email"
                                id="ew-guardian-email-<?php echo esc_attr($enrollment_id); ?>" required />
                        </div>
                        <div class="ew-enrollment-disclaimer">
                            <h3><?php esc_html_e('Información importante', 'enrollment-workshop'); ?></h3>
                            <ol>
                                <?php if (!$self_enrollment): ?>
                                <li>
                                    <?php esc_html_e('La matrícula solo puede realizarse con identificación de la madre registrada.', 'enrollment-workshop'); ?>
                                </li>
                                <?php endif; ?>
                                <li>
                                    <?php esc_html_e('Cada estudiante puede matricularse en un único taller.', 'enrollment-workshop'); ?>
                                </li>
                                <li>
                                    <?php esc_html_e('El registro debe hacerse con el nombre del estudiante.', 'enrollment-workshop'); ?>
                                </li>
                                <li>
                                    <?php esc_html_e('Una vez completada la matrícula, no se puede realizar otra inscripción ni modificarla.', 'enrollment-workshop'); ?>
                                </li>
                                <li>    
                                    <?php esc_html_e('Si el taller no se abre o no se realiza la inscripción en plazo, la gestión se hará internamente en coordinación con la familia y la docente.', 'enrollment-workshop'); ?>
                                </li>
                            </ol>
                        </div>
                        <div class="ew-form-actions ew-form-actions-main">
                            <button type="submit" class="ew-submit-button">
                                <?php esc_html_e('Enviar Matrícula', 'enrollment-workshop'); ?>
                            </button>
                        </div>
                    </div>

                    <div class="ew-confirmation-step" style="display: none;">
                        <h3><?php esc_html_e('Confirmar envío de la matrícula', 'enrollment-workshop'); ?></h3>
                        <p><?php esc_html_e('Revise que la siguiente información sea correcta antes de confirmar el envío.', 'enrollment-workshop'); ?>
                        </p>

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

                        <div class="ew-confirmation-note">
                            <p>
                                <?php esc_html_e('Al presionar “Confirmar Envío” usted declara que la información ingresada es correcta y autoriza la matrícula del estudiante en el curso seleccionado.', 'enrollment-workshop'); ?>
                            </p>
                        </div>

                        <div class="ew-form-actions ew-form-actions-confirmation">
                            <button type="button" class="ew-confirm-submit-button">
                                <?php esc_html_e('Confirmar Envío', 'enrollment-workshop'); ?>
                            </button>
                            <button type="button" class="ew-back-button">
                                <?php esc_html_e('Volver', 'enrollment-workshop'); ?>
                            </button>
                        </div>
                    </div>

                    <div class="ew-form-messages"></div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>