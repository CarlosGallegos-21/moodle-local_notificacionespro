<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
$observers=[
 ['eventname'=>\core\event\user_loggedin::class,'callback'=>\local_notificacionespro\popup::class.'::login'],
 ['eventname'=>\core\event\course_deleted::class,'callback'=>\local_notificacionespro\popup::class.'::deleted'],
];
