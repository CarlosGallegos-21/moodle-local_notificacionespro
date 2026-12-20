<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
namespace local_notificacionespro;

class popup {
    public static function login(\core\event\user_loggedin $event): void {
        global $SESSION;
        $SESSION->npfresh=true;
        $SESSION->npseen=[];
    }
    public static function deleted(\core\event\course_deleted $event): void {
        global $DB;
        foreach([engine::CFG,engine::LOG,engine::SEEN] as $table)$DB->delete_records($table,['courseid'=>$event->objectid]);
    }
    public static function footer(\core\hook\output\before_standard_footer_html_generation $hook): void {
        global $PAGE,$SESSION,$CFG;
        if(!isloggedin()||isguestuser()||is_siteadmin()||during_initial_install()||defined('CLI_SCRIPT')&&CLI_SCRIPT)return;
        if(in_array($PAGE->pagelayout,['embedded','popup','maintenance','print','login','redirect']))return;
        if(!engine::config()['enabled'])return;
        $site=$PAGE->course->id==SITEID;
        $dashboard=in_array($PAGE->pagetype,['my-index','my-courses']);
        $course=!$site && str_starts_with($PAGE->pagetype,'course-view-');
        $fresh=!empty($SESSION->npfresh);
        $until=(int)get_user_preferences('local_notificacionespro_until',0);
        $safe=$dashboard||$course||$PAGE->pagetype==='site-index';
        if(!$fresh&&!$dashboard&&!$course&&!($until&&$safe))return;
        $SESSION->npfresh=false;
        $data=['login'=>(int)$fresh,'dashboard'=>(int)$dashboard,'courseid'=>$course?$PAGE->course->id:0];
        $link=(new \moodle_url(engine::BASE.'popup.php',$data))->out(false);
        $hook->add_html(branding::assets('data-endpoint="'.s($link).'" data-key="'.s(sesskey()).'"'));
    }

    public static function collect(bool $login,bool $dashboard,int $cid): array {
        global $USER,$SESSION,$DB;
        $output=[];$now=time();
        $until=(int)get_user_preferences('local_notificacionespro_until',0);
        if($until>$now)return [];
        $due=$until>0;
        if($due)unset_user_preference('local_notificacionespro_until');
        foreach(engine::courses($USER->id) as $course){
            if(!engine::active($course))continue;
            $id=$course->id;
            $cfg=engine::config($id);
            if(!$cfg['enabled']||!in_array('popup',$cfg['channels']))continue;
            $places=$cfg['places'];
            if(!$due&&!($login&&in_array('login',$places))&&!($dashboard&&in_array('dashboard',$places))&&
                !($cid==$id&&in_array('course',$places)))continue;
            $row=$DB->get_record(engine::SEEN,['userid'=>$USER->id,'courseid'=>$id]);
            $previous=$row->lastseen??0;
            if(!$due&&$cfg['frequency']==='session'&&!empty($SESSION->npseen[$id]))continue;
            if(!$due&&$cfg['frequency']==='daily'&&engine::date($previous,'Ymd')===engine::date($now,'Ymd'))continue;
            if(!$due&&$cfg['frequency']==='hours'&&$now-$previous<$cfg['hours']*HOURSECS)continue;
            $p=engine::progress($course,$USER,$cfg);
            if(!$p||!$p['pending'])continue;
            foreach($p['pending'] as &$task)$task['date']=$task['due']?engine::date($task['due']):'';
            unset($task);
            $output[]=$p;

        }
        return $output;
    }

    public static function acknowledge(string $token): void {
        global $USER,$SESSION,$DB;
        $ids=$SESSION->npoffers[$token]??[];
        unset($SESSION->npoffers[$token]);
        foreach($ids as $id){
            $SESSION->npseen[$id]=true;
            $key=['userid'=>$USER->id,'courseid'=>$id];
            if($DB->record_exists(engine::SEEN,$key))$DB->set_field(engine::SEEN,'lastseen',time(),$key);
            else $DB->insert_record(engine::SEEN,$key+['lastseen'=>time()]);
        }
    }
}
