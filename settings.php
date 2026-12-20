<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
    $ADMIN->add('localplugins',new admin_externalpage('local_notificacionespro',
        get_string('pluginname','local_notificacionespro'),new moodle_url('/local/notificacionespro/index.php')));
}
