<?php
$path = 'D:\sekolah-cerdas\laravel\storage\app\sekolah_media\kop_surat_besar_D8Y31IlU.webp';
$info = @getimagesize($path);
echo "getimagesize: " . var_export($info, true) . "\n";
$fh = fopen($path, 'rb');
$header = fread($fh, 16);
echo "header: " . bin2hex($header) . "\n";
echo "header ascii: " . substr($header, 0, 4) . " riff? " . (substr($header, 0, 4) === 'RIFF' ? 'YA' : 'TIDAK') . "\n";
fclose($fh);
