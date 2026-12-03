<?php

namespace App\Support;

final class CertificatePath
{
    public static function resolve(?string $path): ?string
    {
        $path = trim($path ?? '');
        if ($path === '') {
            return null;
        }
        $windowsDrive = strlen($path) > 2 && ctype_alpha($path[0]) && $path[1] === ':' && in_array($path[2], ['/', chr(92)], true);
        if ($windowsDrive || str_starts_with($path, '/') || str_starts_with($path, chr(92))) {
            return $path;
        }

        return base_path($path);
    }
}
