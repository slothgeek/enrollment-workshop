<?php
/**
 * Email template: Enrollment Confirmation
 *
 * This template can be overridden by copying it to yourtheme/enrollment-workshop/email/enrollment-confirmation.php
 *
 * Available variables:
 * @var string $logo_url        URL of the site logo
 * @var string $site_name       Name of the site
 * @var string $site_url        URL of the site
 * @var string $guardian_name   Name of the guardian
 * @var string $student_name    Name of the student
 * @var string $student_cedula  Student's cedula
 * @var string $course_title    Title of the course
 * @var string $enrollment_title Title of the enrollment period
 * @var string $date            Registration date
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body style="margin: 0; padding: 0; background-color: #ffffff; font-family: Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #ffffff;">
        <tr>
            <td align="center" style="padding: 20px 0;">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0"
                    style="max-width: 600px; width: 100%;">
                    <!-- Header with Logo -->
                    <tr>
                        <td align="center" style="padding: 30px 20px; background-color: #ffffff;">
                            <?php if ($logo_url): ?>
                                <a href="<?php echo esc_url($site_url); ?>" target="_blank">
                                    <img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($site_name); ?>"
                                        style="max-width: 200px; height: auto; display: block;">
                                </a>
                            <?php else: ?>
                                <a href="<?php echo esc_url($site_url); ?>" target="_blank"
                                    style="font-size: 24px; font-weight: bold; color: #333333; text-decoration: none;">
                                    <?php echo esc_html('SEP International School'); ?>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <!-- Content -->
                    <tr>
                        <td style="background-color: #f5f5f5; padding: 40px 30px; border-bottom: #3db166">
                            <h1 style="margin: 0 0 20px 0; font-size: 24px; color: #333333;">
                                <?php esc_html_e('Confirmación de Matrícula', 'enrollment-workshop'); ?>
                            </h1>

                            <p style="margin: 0 0 20px 0; font-size: 16px; line-height: 1.5; color: #555555;">
                                <?php
                                printf(
                                    /* translators: %s: guardian name */
                                    esc_html__('Estimado/a %s,', 'enrollment-workshop'),
                                    esc_html($guardian_name)
                                );
                                ?>
                            </p>

                            <p style="margin: 0 0 30px 0; font-size: 16px; line-height: 1.5; color: #555555;">
                                <?php esc_html_e('La matrícula se ha realizado exitosamente. A continuación los detalles:', 'enrollment-workshop'); ?>
                            </p>

                            <!-- Student Info -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                                style="margin-bottom: 25px;">
                                <tr>
                                    <td style="padding: 15px; background-color: #ffffff; border-radius: 6px;">
                                        <h2
                                            style="margin: 0 0 15px 0; font-size: 16px; color: #333333; border-bottom: 2px solid #f5f5f5; padding-bottom: 10px;">
                                            <?php esc_html_e('Datos del Estudiante', 'enrollment-workshop'); ?>
                                        </h2>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                            <tr>
                                                <td
                                                    style="padding: 5px 0; font-size: 14px; color: #777777; width: 100px;">
                                                    <?php esc_html_e('Nombre:', 'enrollment-workshop'); ?>
                                                </td>
                                                <td
                                                    style="padding: 5px 0; font-size: 14px; color: #333333; font-weight: bold;">
                                                    <?php echo esc_html($student_name); ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 14px; color: #777777;">
                                                    <?php esc_html_e('Cédula:', 'enrollment-workshop'); ?>
                                                </td>
                                                <td
                                                    style="padding: 5px 0; font-size: 14px; color: #333333; font-weight: bold;">
                                                    <?php echo esc_html($student_cedula); ?>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Course Info -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                                style="margin-bottom: 25px;">
                                <tr>
                                    <td style="padding: 15px; background-color: #ffffff; border-radius: 6px;">
                                        <h2
                                            style="margin: 0 0 15px 0; font-size: 16px; color: #333333; border-bottom: 2px solid #f5f5f5; padding-bottom: 10px;">
                                            <?php esc_html_e('Datos del Curso', 'enrollment-workshop'); ?>
                                        </h2>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                            <tr>
                                                <td
                                                    style="padding: 5px 0; font-size: 14px; color: #777777; width: 100px;">
                                                    <?php esc_html_e('Curso:', 'enrollment-workshop'); ?>
                                                </td>
                                                <td
                                                    style="padding: 5px 0; font-size: 14px; color: #333333; font-weight: bold;">
                                                    <?php echo esc_html($course_title); ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 5px 0; font-size: 14px; color: #777777;">
                                                    <?php esc_html_e('Período:', 'enrollment-workshop'); ?>
                                                </td>
                                                <td
                                                    style="padding: 5px 0; font-size: 14px; color: #333333; font-weight: bold;">
                                                    <?php echo esc_html($enrollment_title); ?>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Disclaimer -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                                style="margin-bottom: 25px;">
                                <tr>
                                    <td style="padding: 15px; background-color: #ffffff; border-radius: 6px;">
                                        <h2
                                            style="margin: 0 0 15px 0; font-size: 16px; color: #333333; border-bottom: 2px solid #f5f5f5; padding-bottom: 10px;">
                                            <?php esc_html_e('Notas', 'enrollment-workshop'); ?>
                                        </h2>
                                        <div>
                                            <ul>
                                                <li><?php esc_html_e('En caso de querer modificar la matrícula, comuníquese a cfernandezu@soepa.co', 'enrollment-workshop'); ?></li>
                                                <li><?php esc_html_e('El estudiante solo se puede matricular en uno de los talleres que se ofrecen.', 'enrollment-workshop'); ?></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Registration Date -->
                            <p style="margin: 0 0 30px 0; font-size: 14px; color: #777777;">
                                <?php
                                printf(
                                    /* translators: %s: date */
                                    esc_html__('Fecha de registro: %s', 'enrollment-workshop'),
                                    esc_html($date)
                                );
                                ?>
                            </p>

                            <p style="margin: 0; font-size: 16px; line-height: 1.5; color: #555555;">
                                <?php esc_html_e('Gracias por realizar la matrícula.', 'enrollment-workshop'); ?>
                            </p>
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding: 30px 20px;">
                            <p style="margin: 0 0 10px 0; font-size: 14px; color: #555555;">
                                <?php esc_html_e('Saludos cordiales,', 'enrollment-workshop'); ?>
                            </p>
                            <p style="margin: 0; font-size: 14px; font-weight: bold; color: #333333;">
                                <?php esc_html_e('SEP International School', 'enrollment-workshop'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>