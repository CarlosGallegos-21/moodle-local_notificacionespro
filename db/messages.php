<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
$messageproviders=[];
foreach(['bell'=>['popup'],'mobile'=>['airnotifier'],'both'=>['popup','airnotifier']] as $key=>$channels){
    $defaults=[];
    foreach(['popup','email','airnotifier'] as $channel){
        $defaults[$channel]=in_array($channel,$channels,true)?MESSAGE_PERMITTED+MESSAGE_DEFAULT_ENABLED:MESSAGE_DISALLOWED;
    }
    $messageproviders[$key]=['defaults'=>$defaults];
}
