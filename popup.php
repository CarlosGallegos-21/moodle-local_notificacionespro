<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
define('AJAX_SCRIPT',true);
require_once('../../config.php');
use local_notificacionespro\popup;
use local_notificacionespro\branding;

require_login();
require_sesskey();
if($_SERVER['REQUEST_METHOD']!=='POST'||isguestuser())throw new moodle_exception('invalidaccess');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
$action=optional_param('action','list',PARAM_ALPHA);
if($action==='shown'){
    popup::acknowledge(required_param('token',PARAM_ALPHANUM));
    echo '{"ok":true}';
    exit;
}
if($action==='later'){
    $minutes=required_param('minutes',PARAM_INT);
    if(!in_array($minutes,[15,60,180,1440],true))throw new moodle_exception('invalidparameter');
    $until=time()+$minutes*60;
    set_user_preference('local_notificacionespro_until',$until);
    echo json_encode(['wait'=>$minutes*60]);
    exit;
}
$courses=popup::collect(optional_param('login',false,PARAM_BOOL),
    optional_param('dashboard',false,PARAM_BOOL),optional_param('courseid',0,PARAM_INT));
$token='';
if($courses){
    $token=bin2hex(random_bytes(12));
    $SESSION->npoffers=array_slice($SESSION->npoffers??[],-3,null,true);
    $SESSION->npoffers[$token]=array_column($courses,'courseid');
}
echo json_encode(['name'=>$USER->firstname,'courses'=>$courses,'token'=>$token,
    'brand'=>$courses?branding::read():null,
    'wait'=>max(0,(int)get_user_preferences('local_notificacionespro_until',0)-time()),
    'link'=>$CFG->wwwroot.'/local/notificacionespro/pending.php'],JSON_INVALID_UTF8_SUBSTITUTE);
