<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
require_once('../../config.php');
use local_notificacionespro\engine;
use local_notificacionespro\delivery;

$id=optional_param('courseid',0,PARAM_INT);
$tab=optional_param('tab',$id?'overview':'settings',PARAM_ALPHA);
$admin=has_capability('moodle/site:config',context_system::instance());
$course=$id?get_course($id):get_site();
$ctx=$id?context_course::instance($id):context_system::instance();
require_login($course);
if($id){
    require_capability('local/notificacionespro:manage',$ctx);
    if(groups_get_course_groupmode($course)==SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups',$ctx))throw new moodle_exception('invalidaccess');
}else require_capability('moodle/site:config',$ctx);

function np_url($tab,$courseid,$more=[]){
    return new moodle_url(engine::BASE.'index.php',['courseid'=>$courseid,'tab'=>$tab]+$more);
}
function np_checks($name,$options,$selected){
    echo '<div class="np-checks">';
    foreach($options as $k=>$v)echo '<label><input type="checkbox" name="'.$name.'[]" value="'.s($k).'" '.(in_array($k,$selected)?'checked':'').'>'.s($v).'</label>';
    echo '</div>';
}
function np_select($name,$label,$options,$selected){
    echo '<label>'.s($label).html_writer::select($options,$name,$selected,false).'</label>';
}
function np_open($action,$extra=[]){
    global $id,$tab;
    echo '<form method="post" action="'.np_url($tab,$id)->out().'">';
    foreach(['sesskey'=>sesskey(),'action'=>$action]+$extra as $k=>$v)
        echo '<input type="hidden" name="'.s($k).'" value="'.s($v).'">';
}
function np_flag($name,$label,$on){
    echo '<label><input name="'.$name.'" type="checkbox" value="1" '.($on?'checked':'').'>'.s($label).'</label>';
}
function np_template($name,$label,$value,$tokens){
    echo '<label class="np-field">'.s($label).'<textarea name="'.$name.'" id="np-'.$name.'" maxlength="4000" rows="'.($name==='subject'?2:6).'">'.s($value).'</textarea></label><div class="np-actions">';
    foreach(explode(' ',$tokens) as $t)echo '<button type="button" class="np-token" data-field="np-'.$name.'">{{'.$t.'}}</button>';
    echo '</div>';
}
$cfg=engine::config($id);
$base=engine::config();
$custom=$id&&engine::raw($id);
$edit=$id?array_replace($base,engine::raw($id)):$base;
$channels=['popup'=>'Ventana emergente','email'=>'Correo','bell'=>'Campanita','mobile'=>'Moodle móvil','whatsapp'=>'WhatsApp','telegram'=>'Telegram'];
$places=['login'=>'Al iniciar sesión','dashboard'=>'Área personal y Mis cursos','course'=>'Al entrar al curso'];
$days=[1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'];
$tracked=$id?engine::tracked($course):[];
$action=optional_param('action','',PARAM_ALPHA);
if($action){
    require_sesskey();
    if($_SERVER['REQUEST_METHOD']!=='POST')throw new moodle_exception('invalidaccess');
    if($action==='appearance'){
        require_capability('moodle/site:config',context_system::instance());
        try{
            \local_notificacionespro\branding::save();
        }catch(InvalidArgumentException $ex){
            redirect(np_url('appearance',0),$ex->getMessage(),null,\core\output\notification::NOTIFY_ERROR);
        }
        redirect(np_url('appearance',0),'Apariencia guardada.');
    }
    if($action==='reset'&&$id){
        engine::save($id,[]);redirect(np_url('settings',$id),'El curso vuelve a usar la configuración general.');
    }
    if($action==='save'){
        $settings=engine::defaults();
        foreach(['enabled','teachers','admins'] as $key)$settings[$key]=optional_param($key,0,PARAM_BOOL);
        if(!$id)$settings['test']=!empty($CFG->noemailever)||!empty($CFG->local_notificacionespro_sandbox)||optional_param('test',0,PARAM_BOOL);
        else unset($settings['test']);
        foreach(['days'=>[0,365],'hour'=>[0,23],'hours'=>[1,168],'weeklyday'=>[1,7]] as $key=>[$min,$max])
            $settings[$key]=min($max,max($min,required_param($key,PARAM_INT)));
        foreach(['frequency'=>['daily','session','hours','always'],'digest'=>['unified','separate'],'selection'=>['all','manual']] as $key=>$list){
            $v=optional_param($key,$list[0],PARAM_ALPHA);
            $settings[$key]=in_array($v,$list,true)?$v:$list[0];
        }
        foreach(['channels'=>$channels,'weekdays'=>$days,'places'=>$places,'activities'=>$tracked] as $key=>$options){
            $chosen=optional_param_array($key,[],in_array($key,['weekdays','activities'])?PARAM_INT:PARAM_ALPHA);
            $settings[$key]=array_values(array_intersect(array_keys($options),$chosen));
        }
        if(!$id){$settings['selection']='all';$settings['activities']=[];}
        foreach(['subject','body','weeklybody'] as $key){
            $val=trim(required_param($key,PARAM_TEXT));
            if($val!=='')$settings[$key]=core_text::substr($val,0,4000);
        }
        engine::save($id,$settings);
        redirect(np_url('settings',$id),'Configuración guardada.');
    }
    if($action==='simulate'){
        $stats=delivery::run($id,true,optional_param('student',0,PARAM_INT));
        $text=isset($stats['busy'])?'Ya hay una ejecución en curso.':"Simulación sin envío. Registros nuevos: {$stats['planned']}. Duplicados omitidos: {$stats['skipped']}.";
        redirect(np_url('history',$id),$text);
    }
}
$PAGE->set_context($ctx);
$PAGE->set_url(np_url($tab,$id));
$PAGE->set_title('Notificaciones Pro');
$PAGE->set_heading($id?format_string($course->fullname):'Notificaciones Pro');
$PAGE->set_pagelayout($id?'incourse':'standard');
$PAGE->requires->css(new moodle_url(engine::BASE.'style.css',['v'=>2026121801]));
$PAGE->requires->js(new moodle_url(engine::BASE.'admin.js'));
$records=[];$stats=['Estudiantes'=>0,'Con pendientes'=>0,'Con atrasos'=>0,'Al día'=>0];
if($tab==='overview'&&$id){
    foreach(delivery::roster($course) as $user){
        $p=engine::progress($course,$user,$cfg,true);
        if(!$p)continue;
        $stats['Estudiantes']++;
        if($p['pending'])$stats['Con pendientes']++;else $stats['Al día']++;
        if($p['late'])$stats['Con atrasos']++;
        $records[$user->id]=[$user,$p];
    }
    if(optional_param('excel',false,PARAM_BOOL)){
        require_sesskey();
        $data=[];
        foreach($records as [$u,$p])$data[]=[fullname($u,true),$p['progress'],count($p['pending']),$p['late'],$p['last']?engine::date($p['last']):'Sin acceso',implode(', ',array_column($p['pending'],'name'))];
        \core\dataformat::download_data('seguimiento','excel',['Participante','Progreso (%)','Pendientes','Atrasos','Último acceso','Actividades'],$data);exit;
    }
}
echo $OUTPUT->header();
?>
<div class="np-wrap" id="np-admin">
<div class="np-row"><div><div class="np-label">SEGUIMIENTO ACADÉMICO</div><h2>Notificaciones Pro</h2>
<p><?= $id?format_string($course->fullname):'Configuración de toda la plataforma' ?></p></div>
<span class="np-chip"><?=engine::sandbox()?'Simulación · Sin envíos externos':'Envío real habilitado'?></span></div>
<?php
if($admin){
    $courses=$DB->get_records_select('course','id<>?',[SITEID],'fullname','id,fullname');
    echo '<form class="np-actions" method="get" action="'.(new moodle_url(engine::BASE.'index.php'))->out().'"><label for="menucourseid">Ámbito</label>';
    echo html_writer::select([0=>'Toda la plataforma']+array_map(fn($c)=>engine::plain($c->fullname),$courses),'courseid',$id,false);
    echo '<button class="np-btn">Abrir</button></form>';
}
$tabs=$id?['overview'=>'Seguimiento','settings'=>'Configuración','history'=>'Historial']:['settings'=>'Configuración general','appearance'=>'Apariencia','history'=>'Historial'];
echo '<nav class="np-tabs">';
foreach($tabs as $k=>$label)echo '<a '.($tab===$k?'aria-current="page"':'').' href="'.np_url($k,$id)->out().'">'.$label.'</a>';
echo '</nav>';
if(!$cfg['enabled'])echo '<div class="np-notice">Recordatorios desactivados. Comprueba la configuración general y la del curso.</div>';
if($id&&!engine::active($course))echo '<div class="np-notice">Este curso necesita estar visible, dentro de sus fechas y con el seguimiento de finalización activo.</div>';
if($tab==='appearance' && !$id && $admin){
    require __DIR__.'/appearance.php';
}else if($tab==='settings'){
    if($id){
        echo '<div class="np-row"><p>'.($custom?'Este curso tiene su propia configuración.':'Se aplican los valores generales. Guarda para personalizar este curso.').'</p>';
        if($custom){np_open('reset');echo '<button class="np-btn">Volver a valores generales</button></form>';}
        echo '</div>';
    }
    np_open('save');
    echo '<section class="np-card"><h3>Programación diaria</h3><div class="np-checks">';
    np_flag('enabled','Activar recordatorios',$edit['enabled']);
    if(!$id)np_flag('test','Simular envíos',$edit['test']);
    echo '</div><p>Hora del servidor · '.s(core_date::get_server_timezone_object()->getName()).'. El proceso automático se ejecuta mediante cron de Moodle.</p>';
    if(!empty($CFG->noemailever)||!empty($CFG->local_notificacionespro_sandbox))echo '<div class="np-notice">El laboratorio bloquea los envíos externos, incluso si desmarcas la simulación. Las ventanas del aula sí están activas.</div>';
    echo '<div class="np-grid"><label>Días de espera desde la matrícula o inicio del curso (0 = el mismo día)<input type="number" name="days" min="0" max="365" value="'.(int)$edit['days'].'"></label>';
    np_select('hour','Recordar a partir de',array_map(fn($h)=>sprintf('%02d:00',$h),range(0,23)),$edit['hour']);
    echo '</div><h4>Días de envío</h4>';
    np_checks('weekdays',$days,$edit['weekdays']);
    echo '<h4>Canales</h4>';np_checks('channels',$channels,$edit['channels']);
    echo '<p>'.($id?'Solo se aplican los canales habilitados a nivel general. ':'').'Campanita y móvil usan las preferencias de Moodle. WhatsApp y Telegram requieren credenciales y consentimiento configurados en el servidor.</p>';
    echo '<div class="np-grid">';np_select('digest','Correos por estudiante',['unified'=>'Un resumen diario de los cursos','separate'=>'Un correo por curso'],$edit['digest']);echo '</div></section>';
    if($id){
        echo '<section class="np-card"><h3>Actividades del curso</h3><div class="np-grid">';
        np_select('selection','Supervisar',['all'=>'Todas con finalización','manual'=>'Solo las marcadas abajo'],$edit['selection']);
        echo '</div><p>La selección manual se aplica únicamente a actividades con seguimiento de finalización.</p>';
        np_checks('activities',array_map(fn($name)=>engine::plain($name),$tracked),$edit['activities']);
        if(!$tracked)echo '<p>No hay actividades con finalización configurada.</p>';
        echo '</section>';
    }
    echo '<section class="np-card"><h3>Ventana del estudiante</h3>';
    np_checks('places',$places,$edit['places']);
    echo '<div class="np-grid">';
    np_select('frequency','Mostrar',['daily'=>'Una vez al día','session'=>'Una vez por sesión','hours'=>'Cada cierto número de horas','always'=>'En cada visita'],$edit['frequency']);
    echo '<label>Intervalo en horas<input type="number" name="hours" min="1" max="168" value="'.(int)$edit['hours'].'"></label></div><small>La ventana se muestra cuando hay actividades pendientes. Los días de envío se aplican a los mensajes programados.</small></section>';
    echo '<section class="np-card"><h3>Mensaje del estudiante</h3><p>Pulsa una variable para insertarla en el texto.</p>';
    np_template('subject','Asunto',$edit['subject'],'nombre nombre_curso cantidad progreso');
    np_template('body','Mensaje',$edit['body'],'nombre nombre_curso progreso actividades_pendientes cantidad fecha_limite dias_restantes dias_inactividad enlace_curso');
    echo '</section><section class="np-card"><h3>Informe semanal por curso</h3><div class="np-checks">';
    np_flag('teachers','Docentes',$edit['teachers']);np_flag('admins','Administradores',$edit['admins']);
    echo '</div><div class="np-grid">';np_select('weeklyday','Día del informe',$days,$edit['weeklyday']);echo '</div>';
    np_template('weeklybody','Informe',$edit['weeklybody'],'nombre_curso resumen enlace_curso');
    echo '</section><button class="np-btn np-primary">Guardar configuración</button></form>';
}else if($tab==='overview'&&$id){
    echo '<div class="np-stats">';
    foreach($stats as $label=>$value)echo '<div>'.$label.'<strong>'.$value.'</strong></div>';
    echo '</div><section class="np-card"><div class="np-row"><h3>Progreso por estudiante</h3><div class="np-actions">';
    echo '<a class="np-btn" href="'.np_url('overview',$id,['excel'=>1,'sesskey'=>sesskey()])->out().'">Excel</a>';
    np_open('simulate');echo '<button class="np-btn np-primary">Simular recordatorios</button></form></div></div>';
    echo '<p>La simulación anticipa el envío diario y el informe semanal sin enviar mensajes. Respeta los días de espera y evita duplicados.</p>';
    echo '<input type="search" id="np-search" placeholder="Buscar estudiante" aria-label="Buscar estudiante"><div class="np-scroll"><table><thead><tr><th>Participante</th><th>Progreso</th><th>Pendientes</th><th>Último acceso</th></tr></thead><tbody>';
    foreach($records as [$user,$p]){
        echo '<tr class="np-person"><td><b>'.s(fullname($user,true)).'</b><small>'.($p['eligible']?'':'En periodo de espera').'</small></td><td>'.$p['progress'].' %<progress max="100" value="'.$p['progress'].'"></progress></td><td>'.count($p['pending']).' · '.$p['late'].' con atraso</td><td>'.($p['last']?engine::date($p['last']):'Sin acceso').'</td></tr>';
        echo '<tr><td colspan="4">';
        if($p['pending']){
            [$subject,$body]=engine::message($p,$user,$cfg);
            $example=$p;
            foreach($example['pending'] as &$task)$task['date']=$task['due']?engine::date($task['due']):'';
            unset($task);
            $payload=['name'=>$user->firstname,'courses'=>[$example],'preview'=>true];
            echo '<button type="button" class="np-btn np-sample" data-preview="'.s(json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE)).'">Probar ventana</button>';
            echo '<details><summary>Ver actividades y mensaje</summary><pre>'.s($subject."\n\n".$body).'</pre>';
            np_open('simulate',['student'=>$user->id]);echo '<button class="np-btn">Simular para este estudiante</button></form></details>';
        }else echo 'Al día';
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
    if(!$records)echo '<p>No hay estudiantes activos con actividades supervisadas.</p>';
    echo '</section>';
    $totals=array_values($stats);
    $notstarted=count(array_filter($records,fn($record)=>!$record[1]['last']&&!empty($record[1]['pending'])));
    echo '<details class="np-card"><summary>Vista previa del informe semanal</summary><pre>'.s(delivery::report($course,$cfg,
        ['students'=>$totals[0],'pending'=>$totals[1],'late'=>$totals[2],'complete'=>$totals[3],'inactive'=>$notstarted])).'</pre></details>';
    echo \local_notificacionespro\branding::preview();
}else{
    echo '<section class="np-card"><div class="np-row"><h3>Últimas 100 operaciones</h3>';
    np_open('simulate');echo '<button class="np-btn np-primary">Simular sin enviar</button></form></div>';
    echo '<p>Los informes semanales contienen totales. Los correos consolidados se registran en el ámbito general. Los registros se conservan hasta 90 días.</p>';
    $logs=$DB->get_records(engine::LOG,$id?['courseid'=>$id]:[],'id DESC','*',0,100);
    $types=['daily'=>'Diario','weekly'=>'Semanal','digest'=>'Resumen diario'];
    $statuses=['simulation'=>'Simulación','processing'=>'En proceso','accepted'=>'Aceptado','unavailable'=>'No disponible','error'=>'Error'];
    echo '<div class="np-scroll"><table><thead><tr><th>Fecha</th><th>Destinatario</th><th>Tipo</th><th>Canal</th><th>Estado</th></tr></thead><tbody>';
    foreach($logs as $l){
        $recipient=core_user::get_user($l->userid);
        echo '<tr><td>'.engine::date($l->timecreated).'</td><td>'.($recipient?s(fullname($recipient,true)):'—').'</td><td>'.s($types[$l->kind]).'</td><td>'.s($channels[$l->channel]??'Campanita y móvil').'</td><td>'.s($statuses[$l->status]).'</td></tr>';
    }
    echo '</tbody></table></div>';
    if(!$logs)echo '<p>Sin operaciones.</p>';
    echo '</section>';
}
echo '</div>',$OUTPUT->footer();
