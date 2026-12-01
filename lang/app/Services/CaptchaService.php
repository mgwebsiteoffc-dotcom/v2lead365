<?php

namespace App\Services;

class CaptchaService
{
    // Excludes visually ambiguous characters (0/O, 1/I/l).
    protected string $charset = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    protected int $width = 160;

    protected int $height = 50;

    public function generateCode(int $length = 5): string
    {
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= $this->charset[random_int(0, strlen($this->charset) - 1)];
        }

        return $code;
    }

    /**
     * Render the code as a distorted PNG and return the raw image data.
     */
    public function renderImage(string $code): string
    {
        $image = imagecreatetruecolor($this->width, $this->height);

        $bg = imagecolorallocate($image, 245, 246, 250);
        imagefilledrectangle($image, 0, 0, $this->width, $this->height, $bg);

        foreach (range(1, 6) as $_) {
            $lineColor = imagecolorallocate($image, random_int(180, 210), random_int(180, 210), random_int(180, 210));
            imageline(
                $image,
                random_int(0, $this->width),
                random_int(0, $this->height),
                random_int(0, $this->width),
                random_int(0, $this->height),
                $lineColor
            );
        }

        $font = resource_path('fonts/captcha-font.ttf');
        $charCount = strlen($code);
        $spacing = intdiv($this->width - 24, max($charCount, 1));

        for ($i = 0; $i < $charCount; $i++) {
            $textColor = imagecolorallocate($image, random_int(20, 90), random_int(20, 90), random_int(20, 90));
            $angle = random_int(-20, 20);
            $x = 14 + $i * $spacing;
            $y = random_int(33, 40);

            imagettftext($image, 20, $angle, $x, $y, $textColor, $font, $code[$i]);
        }

        foreach (range(1, 100) as $_) {
            $dotColor = imagecolorallocate($image, random_int(160, 220), random_int(160, 220), random_int(160, 220));
            imagesetpixel($image, random_int(0, $this->width - 1), random_int(0, $this->height - 1), $dotColor);
        }

        ob_start();
        imagepng($image);
        $data = ob_get_clean();
        imagedestroy($image);

        return $data;
    }
}
