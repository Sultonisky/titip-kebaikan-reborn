<?php

namespace Tests\Unit\Services\Payment;

use App\Services\Payment\MidtransConfigurator;
use RuntimeException;
use Tests\TestCase;

class MidtransConfiguratorTest extends TestCase
{
    public function test_apply_refuses_missing_server_key(): void
    {
        config([
            'midtrans.server_key' => '',
            'midtrans.is_production' => false,
            'midtrans.is_sanitized' => true,
            'midtrans.is_3ds' => true,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('MIDTRANS_SERVER_KEY is not configured.');

        (new MidtransConfigurator)->apply();
    }
}
