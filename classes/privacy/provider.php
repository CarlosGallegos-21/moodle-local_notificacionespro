<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
namespace local_notificacionespro\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_notificacionespro\engine;

class provider implements \core_privacy\local\metadata\provider,
        \core_privacy\local\request\user_preference_provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference('local_notificacionespro_until','privacy:snooze');
        $common=['userid'=>'privacy:user','courseid'=>'privacy:course'];
        $collection->add_database_table(engine::SEEN,$common+['lastseen'=>'privacy:time'],'privacy:seen');
        $collection->add_database_table(engine::LOG,$common+[
            'kind'=>'privacy:type','status'=>'privacy:status','stamp'=>'privacy:stamp',
            'channel'=>'privacy:channel','timecreated'=>'privacy:time'],'privacy:log');
        $collection->link_subsystem('core_message','privacy:message');
        foreach(['telegram','whatsapp'] as $service){
            $collection->add_external_location_link($service,['recipient'=>'privacy:recipient','text'=>'privacy:text'],'privacy:external');
        }
        return $collection;
    }

    public static function export_user_preferences(int $userid) {
        $value=get_user_preferences('local_notificacionespro_until',null,$userid);
        if ($value!==null) {
            writer::export_user_preference('local_notificacionespro','local_notificacionespro_until',
                (string)$value,get_string('privacy:snooze','local_notificacionespro'));
        }
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $list=new contextlist();
        foreach([engine::LOG,engine::SEEN] as $table){
            $list->add_from_sql("SELECT DISTINCT c.id FROM {context} c JOIN {".$table."} n ON c.instanceid=n.courseid
                WHERE n.userid=:uid AND ((n.courseid>0 AND c.contextlevel=:course) OR (n.courseid=0 AND c.contextlevel=:site))",
                ['uid'=>$userid,'course'=>CONTEXT_COURSE,'site'=>CONTEXT_SYSTEM]);
        }
        return $list;
    }

    private static function scope(\context $context): ?int {
        return match((int)$context->contextlevel){
            CONTEXT_SYSTEM=>0,CONTEXT_COURSE=>(int)$context->instanceid,default=>null
        };
    }
    public static function get_users_in_context(userlist $userlist) {
        $id=self::scope($userlist->get_context());
        if($id===null)return;
        foreach([engine::LOG,engine::SEEN] as $table){
            $userlist->add_from_sql('userid',"SELECT DISTINCT userid FROM {".$table."} WHERE courseid=?",[$id]);
        }
    }
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach($contextlist->get_contexts() as $context){
            $id=self::scope($context);
            if($id===null)continue;
            $criteria=['courseid'=>$id,'userid'=>$contextlist->get_user()->id];
            $records=$DB->get_records(engine::LOG,$criteria);
            $seen=$DB->get_record(engine::SEEN,$criteria);
            if($seen||$records)writer::with_context($context)->export_data(
                [get_string('pluginname','local_notificacionespro')],(object)['history'=>array_values($records),'popup'=>$seen]);
        }
    }
    private static function erase(\context $context,?array $users){
        global $DB;
        $id=self::scope($context);
        if($id===null||$users===[])return;
        $where='courseid=?';$params=[$id];
        if($users!==null){
            [$in,$ids]=$DB->get_in_or_equal($users);
            $where.=" AND userid $in";
            $params=array_merge($params,$ids);
        }
        foreach([engine::LOG,engine::SEEN] as $table)$DB->delete_records_select($table,$where,$params);
    }
    public static function delete_data_for_all_users_in_context(\context $context){
        self::erase($context,null);
    }
    public static function delete_data_for_user(approved_contextlist $contextlist){
        foreach($contextlist->get_contexts() as $context)self::erase($context,[$contextlist->get_user()->id]);
    }
    public static function delete_data_for_users(approved_userlist $userlist){
        self::erase($userlist->get_context(),$userlist->get_userids());
    }
}
