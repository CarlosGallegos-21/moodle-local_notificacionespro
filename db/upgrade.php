<?php
// Notificaciones Pro - Carlos Antonio Gallegos García - GPL v3 or later.
defined('MOODLE_INTERNAL') || die();

function xmldb_local_notificacionespro_upgrade($oldversion) {
    global $DB;
    if ($oldversion < 2026121802) {
        $table = 'local_notificacionespro_cfg';
        $row = $DB->get_record($table, ['courseid' => 0]);
        if ($row) {
            $options = json_decode($row->options, false, 512, JSON_THROW_ON_ERROR);
            if (in_array($options->days ?? null, [1, '1'], true)) {
                $options->days = 0;
                $DB->set_field($table, 'options', json_encode($options, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), ['id'=>$row->id]);
            }
        }
        upgrade_plugin_savepoint(true, 2026121802, 'local', 'notificacionespro');
    }
    return true;
}
