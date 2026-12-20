<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
$capabilities=['local/notificacionespro:manage'=>[
    'captype'=>'write','contextlevel'=>CONTEXT_COURSE,'riskbitmask'=>RISK_PERSONAL | RISK_SPAM,
    'archetypes'=>['manager'=>CAP_ALLOW,'editingteacher'=>CAP_ALLOW],
]];
