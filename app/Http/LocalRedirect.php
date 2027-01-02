<?php

namespace App\Http;

use Illuminate\Http\Request;

final class LocalRedirect
{
    public static function validate(Request $request, mixed $url): ?string
    {
        if (! is_string($url) || preg_match('/[\x00-\x1f\x7f\\\\]/', $url)) {
            return null;
        }

        $origin = $request->getSchemeAndHttpHost();

        if ($url === $origin) {
            return $origin.'/';
        }

        if (str_starts_with($url, $origin.'/')) {
            $url = substr($url, strlen($origin));
        }

        if (! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return null;
        }

        return $origin.$url;
    }

    public static function intended(Request $request, string $fallback, mixed $submitted = null): string
    {
        return self::validate($request, $request->session()->pull('url.intended', $submitted)) ?? $fallback;
    }
}
