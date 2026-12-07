<?php

declare(strict_types=1);

namespace App\Concerns;

trait ValidatesSafeRedirect
{
    /**
     * Verify that an intended redirect URL points strictly to the current application origin.
     */
    protected function isSafeRedirectUrl(?string $url): bool
    {
        if (empty($url)) {
            return false;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_starts_with($url, '/\\')) {
            return true;
        }

        $targetHost = parse_url($url, PHP_URL_HOST);
        $targetScheme = parse_url($url, PHP_URL_SCHEME);
        $appHost = parse_url(url('/'), PHP_URL_HOST);

        return in_array($targetScheme, ['http', 'https'], true)
            && is_string($targetHost)
            && strcasecmp($targetHost, (string) $appHost) === 0;
    }
}
