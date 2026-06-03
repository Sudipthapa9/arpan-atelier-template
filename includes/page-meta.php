<?php

function appSiteUrl(): string {
    if (defined('SITE_URL') && SITE_URL !== '') {
        return rtrim(SITE_URL, '/');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = appTrustedHost($_SERVER['HTTP_HOST'] ?? 'localhost');

    return $scheme . '://' . $host;
}

function appTrustedHost(string $host): string {
    $host = strtolower(trim(preg_replace('/:\d+$/', '', $host)));
    $host = preg_replace('/[^a-z0-9.-]/', '', $host);
    if ($host === '') {
        return 'localhost';
    }

    $trustedHosts = [];
    if (defined('APP_TRUSTED_HOSTS') && APP_TRUSTED_HOSTS !== '') {
        $trustedHosts = array_filter(array_map('trim', explode(',', strtolower(APP_TRUSTED_HOSTS))));
    } elseif (defined('SITE_URL') && SITE_URL !== '') {
        $siteHost = parse_url(SITE_URL, PHP_URL_HOST);
        if (is_string($siteHost) && $siteHost !== '') {
            $trustedHosts[] = strtolower($siteHost);
        }
    }

    if (empty($trustedHosts)) {
        return $host;
    }

    return in_array($host, $trustedHosts, true) ? $host : $trustedHosts[0];
}

function appAbsoluteUrl(string $path): string {
    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return appSiteUrl() . '/' . ltrim($path, '/');
}

function appCurrentCanonicalUrl(): string {
    $requestPath = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';

    return appAbsoluteUrl($requestPath);
}

function appPageMeta(array $overrides = []): array {
    $defaults = [
        'title' => 'Arpan Atelier - Premium Fashion',
        'description' => 'Arpan Atelier offers calm, polished clothing shaped around clean silhouettes, thoughtful details, and everyday confidence.',
        'type' => 'website',
        'canonical' => appCurrentCanonicalUrl(),
        'image' => appAbsoluteUrl('/assets/image/logo.png'),
    ];

    $meta = array_merge($defaults, array_filter($overrides, static fn($value) => $value !== null && $value !== ''));

    if (substr($meta['image'], 0, 1) === '/') {
        $meta['image'] = appAbsoluteUrl($meta['image']);
    }

    if (substr($meta['canonical'], 0, 1) === '/') {
        $meta['canonical'] = appAbsoluteUrl($meta['canonical']);
    }

    return $meta;
}
