<?php

namespace App\Services\Payment;

use Midtrans\Config;
use RuntimeException;

/**
 * Applies Laravel config to the official Midtrans PHP SDK for Core API.
 *
 * Prefer `Midtrans\CoreApi` (+ status/notification helpers), not Snap.
 * Business outcomes still belong in Payment Actions — this only configures
 * access to gateway facts.
 */
final class MidtransConfigurator
{
    public function apply(): void
    {
        $serverKey = (string) config('midtrans.server_key');

        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY is not configured.');
        }

        Config::$serverKey = $serverKey;
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = (bool) config('midtrans.is_sanitized');
        Config::$is3ds = (bool) config('midtrans.is_3ds');
    }

    /**
     * Public client key for optional Midtrans.js card tokenization (Core API).
     * Not a Snap token.
     */
    public function clientKey(): string
    {
        return (string) config('midtrans.client_key');
    }
}
