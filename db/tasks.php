<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
$tasks=[['classname'=>\local_notificacionespro\task\reminders::class,'blocking'=>0,
    'minute'=>'*/15','hour'=>'*','day'=>'*','month'=>'*','dayofweek'=>'*']];
