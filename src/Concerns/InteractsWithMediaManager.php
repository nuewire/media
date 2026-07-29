<?php

declare(strict_types=1);

namespace Nuewire\Media\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

trait InteractsWithMediaManager
{
    private function ensureAuthorized(string $permission): void
    {
        $authorization = (array) config('nuewire.media.authorization', []);
        $guard = trim((string) ($authorization['guard'] ?? ''));
        $auth = $guard === '' ? Auth::guard() : Auth::guard($guard);
        if ((bool) ($authorization['require_authenticated_user'] ?? true) && ! $auth->check()) {
            abort(403);
        }
        $user = $auth->user();
        if (app()->bound('nuewire.acl.enabled')) {
            if ($user === null || ! method_exists($user, 'can')) {
                abort(403);
            }
            try {
                abort_unless($user->can($permission), 403);
            } catch (Throwable) {
                abort(403);
            }
        }
        $gate = trim((string) ($authorization['gate'] ?? ''));
        if ($gate !== '' && ($user === null || Gate::forUser($user)->denies($gate))) {
            abort(403);
        }
    }

    private function canDo(string $permission): bool
    {
        try {
            $this->ensureAuthorized($permission);
            return true;
        } catch (HttpException) {
            return false;
        }
    }

    private function resolveLocale(?string $locale): string
    {
        $supported = array_values(array_filter((array) config('nuewire.media.supported_locales', ['id', 'en']), 'is_string'));
        $candidate = $locale;
        if ($candidate === null && (bool) config('nuewire.media.remember_locale', true)) {
            try { $candidate = session()->get((string) config('nuewire.media.locale_session_key', 'nuewire.media.locale')); } catch (Throwable) { $candidate = null; }
        }
        $candidate = strtolower(trim((string) $candidate));
        if (in_array($candidate, $supported, true)) {
            return $candidate;
        }
        $fallback = strtolower(trim((string) config('nuewire.media.locale', 'id')));
        return in_array($fallback, $supported, true) ? $fallback : ($supported[0] ?? 'id');
    }

    private function rememberLocale(string $locale): void
    {
        if (! (bool) config('nuewire.media.remember_locale', true)) {
            return;
        }
        try { session()->put((string) config('nuewire.media.locale_session_key', 'nuewire.media.locale'), $locale); } catch (Throwable) {}
    }

    /** @return array<string,string> */
    private function localeOptions(): array
    {
        $labels = ['id' => 'Indonesia', 'en' => 'English'];
        $result = [];
        foreach ((array) config('nuewire.media.supported_locales', ['id', 'en']) as $locale) {
            if (is_string($locale) && $locale !== '') {
                $result[$locale] = $labels[$locale] ?? strtoupper($locale);
            }
        }
        return $result;
    }
}
