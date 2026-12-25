<?php
session_start();
header('Content-Type: image/png');

$captcha_code = substr(str_shuffle("23456789ABCDEFGHJKLMNPQRSTUVWXYZ"), 0, 5); // avoid confusing chars like 0, O, 1, I, l
$_SESSION['captcha'] = $captcha_code;

$image = imagecreatetruecolor(120, 40);

// Colors
$bg_color = imagecolorallocate($image, 240, 240, 240);
$text_color = imagecolorallocate($image, 0, 74, 153); // matching theme primary blue
$line_color = imagecolorallocate($image, 200, 200, 200);
$pixel_color = imagecolorallocate($image, 150, 150, 150);

// Background
imagefilledrectangle($image, 0, 0, 120, 40, $bg_color);

// Lines for noise
for ($i = 0; $i < 6; $i++) {
    imageline($image, rand(0, 120), rand(0, 40), rand(0, 120), rand(0, 40), $line_color);
}

// Pixels for noise
for ($i = 0; $i < 500; $i++) {
    imagesetpixel($image, rand(0, 120), rand(0, 40), $pixel_color);
}

// Text
$font_size = 5; // Built-in font 1-5
$x = 35;
$y = 12;
imagestring($image, $font_size, $x, $y, $captcha_code, $text_color);

imagepng($image);
imagedestroy($image);
?>
