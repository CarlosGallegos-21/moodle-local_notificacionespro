<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
namespace local_notificacionespro;

class delivery {
    public static function roster($course): array {
        return get_enrolled_users(\context_course::instance($course->id),'moodle/course:isincompletionreports',0,'u.*','u.lastname,u.firstname',0,0,true);
    }

    public static function run(int $scope=0,bool $simulate=false,int $only=0): array {
        global $DB,$CFG;
        require_once($CFG->libdir.'/messagelib.php');
        $lock=\core\lock\lock_config::get_lock_factory('local_notificacionespro')->get_lock('dispatch',1);
        if(!$lock)return ['busy'=>1];
        try {
            $stats=['planned'=>0,'skipped'=>0,'failed'=>0];
            $test=$simulate||engine::sandbox();
            $day=(int)engine::date(time(),'N');
            $hour=(int)engine::date(time(),'G');
            $queue=[];
            $base=engine::config();
            if(!$base['enabled'])return $stats;
            $courses=$scope?[get_course($scope)]:$DB->get_records_select('course','visible=1 AND enablecompletion=1 AND id<>?',[SITEID]);
            foreach($courses as $course){
                if(!engine::active($course))continue;
                $cid=$course->id;
                $cfg=engine::config($cid);
                if(!$cfg['enabled'] || (!$simulate && $hour<$cfg['hour']))continue;
                $daily=$simulate || in_array($day,$cfg['weekdays']);
                $weekly=!$only && ($simulate || $day==$cfg['weeklyday']) && ($cfg['teachers']||$cfg['admins']);
                if(!$daily && !$weekly)continue;
                $summary=['students'=>0,'pending'=>0,'late'=>0,'inactive'=>0,'complete'=>0];
                foreach(self::roster($course) as $user){
                    if($only && $only!=$user->id)continue;
                    $p=engine::progress($course,$user,$cfg,true);
                    if(!$p)continue;
                    $summary['students']++;
                    if(!$p['pending']){$summary['complete']++;continue;}
                    $summary['pending']++;
                    if($p['late'])$summary['late']++;
                    if(!$p['last'])$summary['inactive']++;
                    if(!$daily||!$p['eligible'])continue;
                    [$subject,$body]=engine::message($p,$user,$cfg);
                    foreach(self::channels($cfg) as $channel){
                        $bundle=$channel==='email' && $cfg['digest']==='unified' && !$scope;
                        if($bundle){
                            $queue[$user->id]['subjects'][]=$subject;
                            $queue[$user->id]['bodies'][]=$body;
                        }else{
                            self::dispatch($user,$cid,$channel,'daily',$subject,$body,$test,$simulate,$stats);
                        }
                    }
                }
                if($weekly && $summary['students']){
                    $report=self::report($course,$cfg,$summary);
                    $recipients=[];
                    if($cfg['teachers']){
                        foreach(get_enrolled_users(\context_course::instance($cid),'local/notificacionespro:manage',0,'u.*','',0,0,true) as $teacher){
                            if(has_capability('moodle/site:accessallgroups',\context_course::instance($cid),$teacher)
                                || groups_get_course_groupmode($course)!=SEPARATEGROUPS)$recipients[$teacher->id]=$teacher;
                        }
                        foreach(get_enrolled_users(\context_course::instance($cid),'moodle/course:viewreports',0,'u.*','',0,0,true) as $teacher){
                            if(has_capability('moodle/site:accessallgroups',\context_course::instance($cid),$teacher)
                                || groups_get_course_groupmode($course)!=SEPARATEGROUPS)$recipients[$teacher->id]=$teacher;
                        }
                    }
                    if($cfg['admins'])$recipients+=get_admins();
                    foreach($recipients as $recipient){
                        foreach(self::channels($cfg) as $channel){
                            self::dispatch($recipient,$cid,$channel,'weekly','Resumen semanal · '.engine::plain($course->fullname),$report,$test,$simulate,$stats);
                        }
                    }
                }
            }
            foreach($queue as $uid=>$digest){
                $user=\core_user::get_user($uid);
                if(!$user)continue;
                $count=count($digest['bodies']);
                self::dispatch($user,0,'email','digest',$count===1?$digest['subjects'][0]:"Actividades pendientes en $count cursos",
                    implode("\n\n──────────────\n\n",$digest['bodies']),$test,$simulate,$stats);
            }
            $DB->delete_records_select(engine::LOG,'timecreated < ?',[time()-90*DAYSECS]);
            $DB->delete_records_select(engine::SEEN,'lastseen < ?',[time()-90*DAYSECS]);
            return $stats;
        }finally{$lock->release();}
    }

    public static function report($course,$cfg,$s): string {
        $summary="Participantes: {$s['students']}\nCon pendientes: {$s['pending']}\nCon atrasos: {$s['late']}\nSin acceso registrado: {$s['inactive']}\nAl día: {$s['complete']}";
        return strtr($cfg['weeklybody'],['{{nombre_curso}}'=>engine::plain($course->fullname),'{{resumen}}'=>$summary,
            '{{enlace_curso}}'=>(new \moodle_url('/course/view.php',['id'=>$course->id]))->out(false)]);
    }

    public static function channels($cfg): array {
        $out=array_intersect($cfg['channels'],['email','whatsapp','telegram']);
        $bell=in_array('bell',$cfg['channels']);$mobile=in_array('mobile',$cfg['channels']);
        if($bell||$mobile)$out[]=$bell&&$mobile?'both':($bell?'bell':'mobile');
        return $out;
    }

    private static function dispatch($user,$cid,$channel,$kind,$subject,$body,$test,$simulate,&$stats):void {
        global $DB;
        if($user->deleted||$user->suspended||!$user->confirmed)return;
        $period=engine::date(time(),$kind==='weekly'?'o-W':'Y-m-d');
        $stamp=hash('sha256',implode('|',[$user->id,$cid,$kind,$period,$channel,$test?'test':'live']));
        if($DB->record_exists(engine::LOG,['stamp'=>$stamp])){$stats['skipped']++;return;}
        $row=['userid'=>$user->id,'courseid'=>$cid,'kind'=>$kind,'channel'=>$channel,'stamp'=>$stamp,
            'status'=>$test?'simulation':'processing','timecreated'=>time()];
        $id=$DB->insert_record(engine::LOG,$row);
        $stats['planned']++;
        if($test)return;
        try{
            $subject=\core_text::substr(str_replace(["\r","\n"],' ',$subject),0,190);
            if($channel==='email'){
                $ok=email_to_user($user,\core_user::get_support_user(),$subject,$body);
            }else if(in_array($channel,['bell','mobile','both'])){
                $msg=new \core\message\message();
                $msg->component='local_notificacionespro';
                $msg->name=$channel;
                $msg->userfrom=\core_user::get_noreply_user();
                $msg->userto=$user;
                $msg->subject=$subject;
                $msg->fullmessage=$body;
                $msg->fullmessageformat=FORMAT_PLAIN;
                $msg->fullmessagehtml='';
                $msg->smallmessage=$subject;
                $msg->notification=1;
                $msg->courseid=$cid?:SITEID;
                $msg->contexturl=(new \moodle_url('/course/view.php',['id'=>$cid]))->out(false);
                $msg->contexturlname='Abrir curso';
                $ok=(bool)message_send($msg);
            }else{
                $ok=self::external($user->id,$channel,$body,$kind);
            }
            $status=$ok?'accepted':'unavailable';
        }catch(\Throwable $ex){$status='error';}
        if($status!=='accepted')$stats['failed']++;
        $DB->set_field(engine::LOG,'status',$status,['id'=>$id]);
    }

    private static function external(int $userid,string $channel,string $body,string $kind): bool {
        global $CFG;
        if(engine::sandbox())return false;
        require_once($CFG->libdir.'/filelib.php');
        // Only administrator-verified recipients with recorded consent.
        $contacts=$CFG->local_notificacionespro_contacts[$userid]??[];
        $to=$contacts[$channel]??'';
        if(empty($contacts['consent'])||!$to)return false;
        $curl=new \curl();
        $headers=['Content-Type: application/json'];
        if($channel==='telegram'){
            $token=getenv('NP_TELEGRAM_TOKEN');
            if(!preg_match('/^\d+:[A-Za-z0-9_-]+$/D',(string)$token)||!preg_match('/^[1-9]\d+$/D',(string)$to))return false;
            $url="https://api.telegram.org/bot$token/sendMessage";
            $payload=['chat_id'=>$to,'text'=>\core_text::substr($body,0,3900),'disable_web_page_preview'=>true];
        }else{
            $phone=getenv('NP_WA_PHONE_ID');$token=getenv('NP_WA_TOKEN');$version=getenv('NP_WA_VERSION');
            $template=getenv($kind==='weekly'?'NP_WA_REPORT_TEMPLATE':'NP_WA_TEMPLATE');
            if(!$token||!ctype_digit((string)$phone)||!preg_match('/^v\d+\.\d+$/D',(string)$version)||
                !preg_match('/^[a-z0-9_]+$/D',(string)$template)||!preg_match('/^[1-9]\d{7,14}$/D',(string)$to))return false;
            $url="https://graph.facebook.com/$version/$phone/messages";
            $headers[]='Authorization: Bearer '.$token;
            $text=\core_text::substr(preg_replace('/\s+/u',' ',$body),0,750);
            $payload=['messaging_product'=>'whatsapp','to'=>$to,'type'=>'template','template'=>[
                'name'=>$template,'language'=>['code'=>getenv('NP_WA_LANG')?:'es'],
                'components'=>[['type'=>'body','parameters'=>[['type'=>'text','text'=>$text]]]]]];
        }
        $curl->setHeader($headers);
        $response=json_decode($curl->post($url,json_encode($payload),['CURLOPT_TIMEOUT'=>15,'CURLOPT_FOLLOWLOCATION'=>false]),true);
        return $channel==='telegram'?!empty($response['ok']):!empty($response['messages'][0]['id']);
    }
}
