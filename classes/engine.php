<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
namespace local_notificacionespro;

class engine {
    const CFG='local_notificacionespro_cfg';
    const LOG='local_notificacionespro_log';
    const SEEN='local_notificacionespro_seen';
    const BASE='/local/notificacionespro/';
    public static function defaults(): array {
        return [
            'enabled'=>1,'test'=>1,'days'=>0,'hour'=>8,'weekdays'=>[1,2,3,4,5,6,7],
            'channels'=>['email','bell','popup'],'places'=>['login','dashboard','course'],
            'frequency'=>'daily','hours'=>6,'digest'=>'unified','selection'=>'all','activities'=>[],
            'teachers'=>1,'admins'=>1,'weeklyday'=>1,'subject'=>'Tienes actividades pendientes en {{nombre_curso}}',
            'body'=>"Hola, {{nombre}}.\n\nTu progreso en {{nombre_curso}} es del {{progreso}} %.\n\n{{actividades_pendientes}}\n\nContinúa aquí: {{enlace_curso}}",
            'weeklybody'=>"Resumen de {{nombre_curso}}\n\n{{resumen}}\n\n{{enlace_curso}}",
        ];
    }

    public static function raw(int $id): array {
        global $DB;
        $value=$DB->get_field(self::CFG,'options',['courseid'=>$id]);
        return $value ? (json_decode($value,true) ?: []) : [];
    }

    public static function config(int $id=0): array {
        $base=array_replace(self::defaults(),self::raw(0));
        if (!$id) return $base;
        $out=array_replace($base,self::raw($id));
        $out['test']=$base['test'];
        $out['enabled']=$base['enabled'] && $out['enabled'];
        $out['channels']=array_values(array_intersect($base['channels'],$out['channels']));
        $out['admins']=$base['admins'] && $out['admins'];
        return $out;
    }

    public static function sandbox(): bool {
        global $CFG;
        return !empty($CFG->noemailever) || !empty($CFG->local_notificacionespro_sandbox) || self::config()['test'];
    }

    public static function save(int $id, array $values): void {
        global $DB;
        $row=$DB->get_record(self::CFG,['courseid'=>$id]);
        if (!$values) {
            $DB->delete_records(self::CFG,['courseid'=>$id]);
            return;
        }
        $record=['courseid'=>$id,'options'=>json_encode($values,JSON_UNESCAPED_UNICODE)];
        if ($row) $DB->update_record(self::CFG,['id'=>$row->id]+$record);
        else $DB->insert_record(self::CFG,$record);
    }

    public static function date(int $timestamp,string $format='d/m/Y H:i'): string {
        return (new \DateTimeImmutable('@'.$timestamp))->setTimezone(\core_date::get_server_timezone_object())->format($format);
    }

    public static function courses(int $userid): array {
        return enrol_get_users_courses($userid,true,'id,fullname,visible,startdate,enddate,enablecompletion,groupmode,groupmodeforce');
    }

    public static function active($course): bool {
        return $course->id!=SITEID && $course->visible && $course->startdate<=time() &&
            (!$course->enddate || $course->enddate>time()) && $course->enablecompletion;
    }

    public static function tracked($course): array {
        global $CFG;
        require_once($CFG->libdir.'/completionlib.php');
        $list=[];
        foreach(get_fast_modinfo($course)->get_cms() as $cm){
            if (!$cm->deletioninprogress && $cm->has_view() && $cm->completion!=COMPLETION_TRACKING_NONE) {
                $list[$cm->id]=$cm->get_formatted_name();
            }
        }
        return $list;
    }

    private static function due($cm,int $userid): int {
        global $DB;
        $deadline=(int)$cm->completionexpected;
        if($cm->modname==='assign'){
            $due=(int)$DB->get_field('assign','duedate',['id'=>$cm->instance]);
            $ext=(int)$DB->get_field('assign_user_flags','extensionduedate',['assignment'=>$cm->instance,'userid'=>$userid]);
            $field='duedate';
        } else if ($cm->modname==='quiz'){
            $due=(int)$DB->get_field('quiz','timeclose',['id'=>$cm->instance]);
            $ext=0;
            $field='timeclose';
        } else return $deadline;
        $mod=$cm->modname;
        $overrides=$DB->get_records($mod.'_overrides',[($mod==='assign'?'assignid':'quiz')=>$cm->instance]);
        $groups=[];$personal=null;
        if ($overrides) {
            $membership=groups_get_user_groups($cm->course,$userid)[0]??[];
            foreach($overrides as $override){
                if($override->$field===null) continue;
                if($override->userid==$userid)$personal=(int)$override->$field;
                if($override->groupid && in_array($override->groupid,$membership))$groups[]=(int)$override->$field;
            }
        }
        if($groups)$due=in_array(0,$groups,true)?0:max($groups);
        $due=$personal??$due;
        return max($ext,$due) ?: $deadline;
    }

    public static function progress($course,$user,array $cfg,bool $force=false): ?array {
        global $CFG,$DB;
        require_once($CFG->libdir.'/completionlib.php');
        if(!self::active($course) || !$cfg['enabled'] || $user->suspended || $user->deleted || !$user->confirmed)return null;
        $ctx=\context_course::instance($course->id);
        if(!is_enrolled($ctx,$user,'moodle/course:isincompletionreports',true))return null;
        $now=time();
        $start=(int)$DB->get_field_sql('SELECT MIN(CASE WHEN ue.timestart>0 THEN ue.timestart ELSE ue.timecreated END)
            FROM {user_enrolments} ue JOIN {enrol} e ON e.id=ue.enrolid
            WHERE e.courseid=? AND ue.userid=? AND ue.status=0 AND e.status=0
            AND ue.timestart<=? AND (ue.timeend=0 OR ue.timeend>?)',[$course->id,$user->id,$now,$now]);
        $start=max($start,$course->startdate);
        $eligible=$now>=($start+$cfg['days']*DAYSECS);
        if(!$force && !$eligible)return null;
        $last=(int)$DB->get_field('user_lastaccess','timeaccess',['userid'=>$user->id,'courseid'=>$course->id]);
        $idle=max(0,(int)floor(($now-($last?:$start))/DAYSECS));
        $completion=new \completion_info($course);
        if(!$completion->is_enabled())return null;
        $pending=[];$total=0;$done=0;$late=0;
        foreach(get_fast_modinfo($course,$user->id)->get_cms() as $cm){
            if(!$cm->completion || $cm->deletioninprogress || !$cm->uservisible || !$cm->has_view() || !$cm->url)continue;
            if($cfg['selection']==='manual' && !in_array($cm->id,$cfg['activities']))continue;
            $state=(int)$completion->get_data($cm,true,$user->id)->completionstate;
            $total++;
            if(in_array($state,[COMPLETION_COMPLETE,COMPLETION_COMPLETE_PASS],true)){
                $done++;
                continue;
            }
            $due=self::due($cm,$user->id);
            $overdue=$due>0 && $due<$now;
            if($overdue)$late++;
            $status=$state===COMPLETION_COMPLETE_FAIL?'No aprobada':($overdue?'Atrasada':($due && $due-$now<2*DAYSECS?'Próxima a vencer':'Pendiente'));
            $pending[]=['id'=>$cm->id,'name'=>self::plain($cm->name),'url'=>$cm->url->out(false),
                'due'=>$due,'status'=>$status,'overdue'=>$overdue];
        }
        if(!$total)return null;
        usort($pending,fn($a,$b)=>($a['due']?:PHP_INT_MAX)<=>($b['due']?:PHP_INT_MAX));
        $url=(new \moodle_url('/course/view.php',['id'=>$course->id]))->out(false);
        return ['courseid'=>$course->id,'name'=>self::plain($course->fullname),'url'=>$url,'eligible'=>$eligible,
            'total'=>$total,'done'=>$done,'pending'=>$pending,'late'=>$late,'progress'=>(int)round(100*$done/$total),
            'last'=>$last,'idle'=>$idle,'start'=>$start];
    }

    public static function plain(string $text): string {
        return html_entity_decode(strip_tags($text),ENT_QUOTES|ENT_HTML5,'UTF-8');
    }

    public static function message(array $p,$user,array $cfg): array {
        $tasks=[];
        foreach($p['pending'] as $task){
            $tasks[]='• '.$task['name'].' · '.$task['status'].($task['due']?' · '.self::date($task['due']):'')."\n".$task['url'];
        }
        $due=$p['pending'][0]['due']??0;
        $tokens=['{{nombre}}'=>fullname($user,true),'{{nombre_curso}}'=>$p['name'],'{{progreso}}'=>$p['progress'],
            '{{actividades_pendientes}}'=>implode("\n\n",$tasks),'{{fecha_limite}}'=>$due?self::date($due):'Sin fecha',
            '{{dias_restantes}}'=>$due?(int)ceil(($due-time())/DAYSECS):'—','{{dias_inactividad}}'=>$p['idle'],
            '{{enlace_curso}}'=>$p['url'],'{{cantidad}}'=>count($tasks)];
        return [strtr($cfg['subject'],$tokens),strtr($cfg['body'],$tokens)];
    }
}
