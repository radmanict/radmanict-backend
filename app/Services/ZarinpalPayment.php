<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ZarinpalPayment
{
    private function baseUrl(): string
    {
        return config('services.zarinpal.sandbox')
            ? 'https://sandbox.zarinpal.com/pg/v4/payment'
            : 'https://api.zarinpal.com/pg/v4/payment';
    }

    public function request(int $amountToman, string $callbackUrl, string $description, array $metadata = []): array
    {
        $merchantId = (string) config('services.zarinpal.merchant_id');
        if ($merchantId === '') {
            throw new RuntimeException('شناسه پذیرنده زرین‌پال در تنظیمات سرور ثبت نشده است.');
        }

        $response = Http::acceptJson()->asJson()->timeout(20)->post($this->baseUrl().'/request.json', [
            'merchant_id' => $merchantId,
            'amount' => $amountToman * 10,
            'callback_url' => $callbackUrl,
            'description' => mb_substr($description, 0, 250),
            'metadata' => array_filter($metadata),
        ])->throw()->json();

        $data = $response['data'] ?? [];
        if (($data['code'] ?? null) !== 100 || empty($data['authority'])) {
            throw new RuntimeException($response['errors']['message'] ?? $data['message'] ?? 'ایجاد درخواست پرداخت در زرین‌پال ناموفق بود.');
        }

        $base = config('services.zarinpal.sandbox') ? 'https://sandbox.zarinpal.com/pg/StartPay/' : 'https://www.zarinpal.com/pg/StartPay/';
        return ['authority' => $data['authority'], 'payment_url' => $base.$data['authority'], 'response' => $response];
    }

    public function verify(string $authority, int $amountToman): array
    {
        $merchantId = (string) config('services.zarinpal.merchant_id');
        if ($merchantId === '') {
            throw new RuntimeException('شناسه پذیرنده زرین‌پال در تنظیمات سرور ثبت نشده است.');
        }

        $response = Http::acceptJson()->asJson()->timeout(20)->post($this->baseUrl().'/verify.json', [
            'merchant_id' => $merchantId,
            'amount' => $amountToman * 10,
            'authority' => $authority,
        ])->throw()->json();

        $data = $response['data'] ?? [];
        if (! in_array((int) ($data['code'] ?? 0), [100, 101], true)) {
            throw new RuntimeException($response['errors']['message'] ?? $data['message'] ?? 'تأیید پرداخت توسط زرین‌پال انجام نشد.');
        }

        return ['ref_id' => (string) ($data['ref_id'] ?? ''), 'code' => (int) $data['code'], 'response' => ['code' => (int) $data['code'], 'message' => (string) ($data['message'] ?? ''), 'fee_type' => $data['fee_type'] ?? null, 'fee' => $data['fee'] ?? null]];
    }
}
