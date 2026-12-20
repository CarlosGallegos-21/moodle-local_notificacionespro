<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();
use local_notificacionespro\branding;
$options=branding::read();
?>
<div class="np-appearance">
<form id="np-brandform" class="np-card" enctype="multipart/form-data" method="post" action="<?=np_url('appearance',0)->out()?>">
<input type="hidden" name="sesskey" value="<?=s(sesskey())?>">
<input type="hidden" name="action" value="appearance">
<h3>Identidad de la institución</h3>
<p>Este diseño se aplica a las ventanas de todos los cursos.</p>
<label class="np-field">Logo de la institución
<input type="file" name="institutionlogo" accept="image/png,image/jpeg"></label>
<small>PNG o JPG de hasta 2 MB. Se conserva la proporción.</small>
<div class="np-checks"><?php np_flag('deletelogo','Quitar logo',false); ?></div>
<h4>Colores</h4>
<?php foreach(['header'=>'Encabezado','primary'=>'Botón principal','accent'=>'Barra de progreso'] as $key=>$label): ?>
<label class="np-swatch"><span><?=$label?></span><input type="color" name="<?=$key?>" value="<?=s($options[$key])?>" data-default="<?=branding::DEFAULTS[$key]?>"><code><?=s(strtoupper($options[$key]))?></code></label>
<?php endforeach ?>
<p>El color del texto se ajusta automáticamente al fondo.</p>
<div class="np-actions"><button type="button" class="np-btn" id="np-defaults">Restablecer colores</button>
<button class="np-btn np-primary">Guardar apariencia</button></div>
</form>
<div><div class="np-row"><h3>Vista previa en vivo</h3><button id="np-full" type="button" form="np-brandform" class="np-btn">Probar ventana</button></div>
<div id="np-live"></div></div>
</div>
<?=branding::preview()?>
