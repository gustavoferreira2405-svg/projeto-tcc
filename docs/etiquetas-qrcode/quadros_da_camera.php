<?php

require __DIR__.'/../../backend/vendor/autoload.php';

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

[, $conteudo, $destino] = $argv;

$opcoes = new QROptions([
    'outputInterface' => QRGdImagePNG::class,
    'outputBase64' => false,
    'eccLevel' => EccLevel::Q,
    'scale' => 10,
    'imageTransparent' => false,
]);

$qr = imagecreatefromstring((new QRCode($opcoes))->render($conteudo));
$lado = 400;
$quadro = imagecreatetruecolor(640, 480);
imagefill($quadro, 0, 0, imagecolorallocate($quadro, 255, 255, 255));
imagecopyresized($quadro, $qr, (640 - $lado) / 2, (480 - $lado) / 2, 0, 0, $lado, $lado, imagesx($qr), imagesy($qr));

ob_start();
imagejpeg($quadro, null, 92);
file_put_contents($destino, str_repeat((string) ob_get_clean(), 30));
