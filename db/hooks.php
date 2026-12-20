<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
$callbacks=[['hook'=>\core\hook\output\before_standard_footer_html_generation::class,
    'callback'=>\local_notificacionespro\popup::class.'::footer']];
