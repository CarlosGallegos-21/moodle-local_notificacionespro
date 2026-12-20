<?php
/**
 * Notificaciones Pro.
 * @package local_notificacionespro
 * @copyright 2026 Carlos Antonio Gallegos García
 * @license https://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */
namespace local_notificacionespro;

final class branding {
    public const VERSION = 2026121801;
    public const DEFAULTS = ['primary'=>'#086b63','header'=>'#10334b','accent'=>'#32c3a0'];

    public static function read(): array {
        $options = json_decode((string)get_config('local_notificacionespro','appearance'), true) ?: [];
        return array_replace(self::DEFAULTS, ['logo'=>''], $options);
    }

    public static function save(): void {
        $options = self::read();
        foreach (self::DEFAULTS as $key=>$default) {
            $color = required_param($key, PARAM_RAW_TRIMMED);
            if (!preg_match('/^#[a-fA-F0-9]{6}$/D', $color)) {
                throw new \InvalidArgumentException('Elige un color válido.');
            }
            $options[$key] = $color;
        }
        if (optional_param('deletelogo', false, PARAM_BOOL)) {
            $options['logo']='';
        }
        if (isset($_FILES['institutionlogo']) && $_FILES['institutionlogo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $f = $_FILES['institutionlogo'];
            if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > 2097152) {
                throw new \InvalidArgumentException('El logo debe pesar como máximo 2 MB.');
            }
            if (!function_exists('imagecreatefromstring')) {
                throw new \InvalidArgumentException('Activa la extensión GD de PHP para subir el logo.');
            }
            $bytes = file_get_contents($f['tmp_name']);
            $info = @getimagesizefromstring($bytes);
            if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true) ||
                    $info[0]*$info[1] > 8000000 || max($info[0],$info[1]) > 8192) {
                throw new \InvalidArgumentException('Usa una imagen PNG o JPG de hasta 8 megapíxeles.');
            }
            $image = @imagecreatefromstring($bytes);
            if (!$image) {
                throw new \InvalidArgumentException('No se pudo leer la imagen.');
            }
            $ratio = min(1, 420/$info[0], 120/$info[1]);
            $w=max(1,(int)round($info[0]*$ratio));
            $h=max(1,(int)round($info[1]*$ratio));
            $out=imagecreatetruecolor($w,$h);
            imagealphablending($out,false);
            imagesavealpha($out,true);
            imagecopyresampled($out,$image,0,0,0,0,$w,$h,$info[0],$info[1]);
            ob_start();
            imagepng($out);
            $options['logo']='data:image/png;base64,'.base64_encode(ob_get_clean());
        }
        set_config('appearance',json_encode($options,JSON_UNESCAPED_SLASHES),'local_notificacionespro');
    }

    public static function assets(string $attributes): string {
        global $CFG;
        $url=$CFG->wwwroot.engine::BASE.'popup.js?v='.self::VERSION;
        // Critical CSS precedes the deferred script even on the first uncached page.
        return '<style id="np-critical">'.file_get_contents(__DIR__.'/../popup.css').'</style>'.
            '<script defer src="'.s($url).'" '.$attributes.'></script>';
    }
    public static function preview(): string {
        return self::assets('data-preview="1" data-brand="'.s(json_encode(self::read())).'"');
    }
}
