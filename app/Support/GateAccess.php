<?php

namespace App\Support;

use Illuminate\Http\Request;

class GateAccess
{
    public static function codeForGate(int $gateId): string
    {
        $codes = config('gates.codes', []);
        return trim((string) ($codes[$gateId] ?? ''));
    }

    public static function tokenForGate(int $gateId): ?string
    {
        $code = static::codeForGate($gateId);
        if ($code === '') {
            return null;
        }

        // Diikat ke gateId + APP_KEY + hash kode agar ganti di .env otomatis revoke cookie lama
        return hash_hmac('sha256', $gateId . '|' . $code, (string) config('app.key'));
    }

    public static function isAuthorized(Request $request, int $gateId): bool
    {
        $expectedToken = static::tokenForGate($gateId);
        if ($expectedToken === null) {
            return false;
        }

        $cookieName = (string) config('gates.cookie_name', 'gate_kiosk_code');
        $payload = json_decode((string) $request->cookie($cookieName, ''), true);

        if (!is_array($payload)) {
            return false;
        }

        $cookieGateId = (int) ($payload['gate_id'] ?? 0);
        $cookieToken  = (string) ($payload['token'] ?? '');

        if ($cookieGateId !== $gateId || $cookieToken === '') {
            return false;
        }

        return hash_equals($expectedToken, $cookieToken);
    }

    public static function verifyInputCode(int $gateId, string $inputCode): bool
    {
        $expected = static::codeForGate($gateId);
        if ($expected === '') {
            return false;
        }

        return hash_equals($expected, trim($inputCode));
    }
}