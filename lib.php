<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
function local_notificacionespro_extend_navigation_course($navigation,$course,$context) {
    if(has_capability('local/notificacionespro:manage',$context)){
        $navigation->add(get_string('pluginname','local_notificacionespro'),
            new moodle_url('/local/notificacionespro/index.php',['courseid'=>$course->id]),
            navigation_node::TYPE_CUSTOM,null,'notificacionespro');
    }
}
