<?php

namespace App\Support;

/** Letak berkas logo PASSETRA asli (public/images/logo-passetra.*); null bila belum dipasang. */
final class LogoPassetra
{
    public static function berkas(): ?string
    {
        foreach (['png', 'webp', 'jpg', 'jpeg', 'svg'] as $ext) {
            if (is_file(public_path("images/logo-passetra.$ext"))) {
                return "images/logo-passetra.$ext";
            }
        }

        return null;
    }

    public static function url(): ?string
    {
        $b = self::berkas();

        return $b ? asset($b).'?v='.filemtime(public_path($b)) : null;
    }
}
