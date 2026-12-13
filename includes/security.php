<?php

if (!function_exists('e')) {
    /** Escape a value for safe output inside HTML (prevents XSS). */
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    /** Returns the session's CSRF token, creating it if needed. */
    function csrf_token(): string {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_verify')) {
    /** True only if $token matches the session's CSRF token (constant-time compare). */
    function csrf_verify($token): bool {
        return is_string($token)
            && !empty($_SESSION['csrf_token'])
            && is_string($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('redirect_to_page')) {
    /**
     * Redirect to another page of THIS site, e.g. redirect_to_page('profile').
     * It takes a page key, never a URL, so it cannot be used as an open redirect.
     * If output has already started, a JavaScript redirect is used instead
     * (the caller should `return;` right after this call).
     */
    function redirect_to_page(string $page): void {
        $url = 'index.php?page=' . rawurlencode($page);
        if (!headers_sent()) {
            header('Location: ' . $url);
            exit;
        }
        echo '<script>window.location.replace(' . json_encode($url) . ');</script>';
    }
}