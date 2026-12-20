<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
namespace local_notificacionespro\task;

class reminders extends \core\task\scheduled_task {
    public function get_name(): string {
        return get_string('task','local_notificacionespro');
    }
    public function execute() {
        \local_notificacionespro\delivery::run();
    }
}
