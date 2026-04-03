<?php
declare(strict_types=1);

/**
 * URL helper functions.
 *
 * Provides a simple base_url() helper so views and controllers can build
 * links relative to the configured BASE_URL instead of hardcoding paths.
 */

if (!function_exists('base_url')) {
    /**
     * Build a URL relative to BASE_URL.
     *
     * Examples:
     *   base_url();                          // => BASE_URL
     *   base_url('assets/css/base.css');     // => BASE_URL . '/assets/css/base.css'
     *   base_url('?module=customer&action=index');
     */
    function base_url(string $path = ''): string
    {
        $path = ltrim($path, '/');

        if ($path === '') {
            return BASE_URL;
        }

        // Handle query strings or fragments passed directly.
        if ($path[0] === '?' || $path[0] === '#') {
            return BASE_URL . $path;
        }

        return BASE_URL . '/' . $path;
    }
}


