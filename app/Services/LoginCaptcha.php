<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LoginCaptcha
{
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function issue(string $scope, string $session): array
    {
        $code = $this->createCode();
        $id = (string) Str::uuid();
        $image = $this->image($code);
        Cache::put($this->key($scope, $session, $id), $this->digest($code), now()->addMinutes(5));

        return ['id' => $id, 'image' => $image];
    }

    public function verify(string $scope, string $session, ?string $id, ?string $answer): bool
    {
        if (!$id || !$answer) {
            return false;
        }

        $expected = Cache::pull($this->key($scope, $session, $id));

        return is_string($expected) && hash_equals($expected, $this->digest(strtoupper(trim($answer))));
    }

    public function createCode(): string
    {
        $code = '';
        for ($index = 0; $index < 6; $index++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }

    private function image(string $code): string
    {
        $image = imagecreatetruecolor(190, 60);
        $background = imagecolorallocate($image, 239, 246, 255);
        imagefill($image, 0, 0, $background);
        $noise = imagecolorallocate($image, 174, 199, 222);
        for ($index = 0; $index < 9; $index++) {
            imageline($image, random_int(0, 189), random_int(0, 59), random_int(0, 189), random_int(0, 59), $noise);
        }

        foreach (str_split($code) as $index => $character) {
            $glyph = imagecreatetruecolor(12, 20);
            imagefill($glyph, 0, 0, imagecolorallocate($glyph, 239, 246, 255));
            $ink = imagecolorallocate($glyph, random_int(18, 38), random_int(44, 80), random_int(74, 115));
            imagestring($glyph, 5, 1, 2, $character, $ink);
            imagecopyresampled($image, $glyph, 11 + $index * 28 + random_int(0, 3), random_int(5, 19),
                0, 0, 22, 36, 12, 20);
            imagedestroy($glyph);
        }

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($png);
    }

    private function key(string $scope, string $session, string $id): string
    {
        return 'login-captcha:'.hash('sha256', $scope.'|'.$session.'|'.$id);
    }

    private function digest(string $answer): string
    {
        return hash_hmac('sha256', $answer, config('app.key'));
    }
}
