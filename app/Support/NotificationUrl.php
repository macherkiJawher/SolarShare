<?php

namespace App\Support;

class NotificationUrl
{
    public static function isSafeInternal(mixed $url): bool
    {
        if (
            ! is_string($url)
            || $url === ''
            || trim($url) !== $url
            || ! str_starts_with($url, '/')
            || str_starts_with($url, '//')
            || str_contains($url, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $url)
            || preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f)/i', $url)
        ) {
            return false;
        }

        $parts = parse_url($url);
        if (
            $parts === false
            || isset($parts['scheme'])
            || isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            return false;
        }

        $path = $parts['path'] ?? '';
        if (
            ! str_starts_with($path, '/')
            || preg_match('/%(?:2f|5c|2e)/i', $path)
        ) {
            return false;
        }

        foreach (explode('/', rawurldecode($path)) as $segment) {
            if ($segment === '.' || $segment === '..') {
                return false;
            }
        }

        return true;
    }
}
