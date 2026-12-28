<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class DeviceFingerprintService
{
    private string $secret;
    private string $cookieName;
    private int $cookieLifetimeDays;

    public function __construct()
    {
        $this->secret = (string) config('quiz.device_token.secret');
        $this->cookieName = (string) config('quiz.device_token.cookie_name', 'device_token');
        $this->cookieLifetimeDays = (int) config('quiz.device_token.cookie_lifetime_days', 365);
    }

    public function resolveDeviceToken(Request $request): array
    {
        $existing = $request->cookie($this->cookieName);

        if ($existing && $this->isValidSignedToken($existing)) {
            return [$existing, false];
        }

        return [$this->mintSignedToken(), true];
    }

    public function attachCookie(string $rawToken): void
    {
        Cookie::queue(
            name: $this->cookieName,
            value: $rawToken,
            minutes: $this->cookieLifetimeDays * 24 * 60,
            path: '/',
            domain: null,
            // FIX: secure=true only in production, otherwise the cookie
            // is silently rejected by the browser over plain http://localhost.
            secure: app()->environment('production'),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );
    }

    public function buildHashes(Request $request, string $deviceToken, string $clientFingerprint): array
    {
        $ipSubnet = $this->ipSubnet($request->ip());
        $userAgent = (string) $request->userAgent();

        return [
            'device_token_hash' => hash_hmac('sha256', $deviceToken, $this->secret),
            'fingerprint_hash' => hash_hmac(
                'sha256',
                $deviceToken . '|' . $clientFingerprint,
                $this->secret
            ),
            'ip_hash' => hash_hmac('sha256', $ipSubnet, $this->secret),
            'user_agent_hash' => hash_hmac('sha256', $userAgent, $this->secret),
        ];
    }

    private function mintSignedToken(): string
    {
        $raw = Str::random(40);
        $signature = hash_hmac('sha256', $raw, $this->secret);

        return $raw . '.' . $signature;
    }

    private function isValidSignedToken(string $token): bool
    {
        if (! str_contains($token, '.')) {
            return false;
        }

        [$raw, $signature] = explode('.', $token, 2);

        return hash_equals(hash_hmac('sha256', $raw, $this->secret), $signature);
    }

    private function ipSubnet(?string $ip): string
    {
        if (! $ip) {
            return 'unknown';
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            return implode('.', array_slice($parts, 0, 3)) . '.0/24';
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $parts = explode(':', $ip);
            return implode(':', array_slice($parts, 0, 4)) . '::/64';
        }

        return $ip;
    }
}
