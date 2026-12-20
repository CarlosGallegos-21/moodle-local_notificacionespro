<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
require_once('../../config.php');
use local_notificacionespro\engine;
require_login();
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url(engine::BASE.'pending.php'));
$PAGE->set_title('Mis actividades pendientes');
$PAGE->set_heading('Mis actividades pendientes');
$PAGE->requires->css(new moodle_url(engine::BASE.'style.css'));
echo $OUTPUT->header();
echo '<div class="np-wrap"><div class="np-label">MI APRENDIZAJE</div><h2>Mis actividades pendientes</h2><p>Revisa qué falta y abre cada actividad desde aquí.</p>';
$total=0;
foreach(engine::courses($USER->id) as $c){
    $p=engine::progress($c,$USER,engine::config($c->id),true);
    if(!$p||!$p['pending'])continue;
    $total+=count($p['pending']);
    echo '<section class="np-card"><div class="np-row"><h3>'.s($p['name']).'</h3><strong>'.$p['progress'].' %</strong></div>';
    echo '<progress aria-label="Progreso" value="'.$p['progress'].'" max="100"></progress>';
    foreach($p['pending'] as $task){
        echo '<div class="np-task"><div><b>'.s($task['name']).'</b><small class="'.($task['overdue']?'np-late':'').'">'.s($task['status']).($task['due']?' · '.engine::date($task['due']):'').'</small></div>';
        echo '<a class="np-btn" href="'.s($task['url']).'">Abrir →</a></div>';
    }
    echo '</section>';
}
if(!$total)echo '<section class="np-card"><h3>Estás al día</h3><p>No tienes actividades pendientes en los cursos supervisados.</p></section>';
echo '</div>',$OUTPUT->footer();
