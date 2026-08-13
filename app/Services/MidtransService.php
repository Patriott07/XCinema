<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Log;
use Midtrans\Snap;

class MidtransService
{
    public function __construct()
    {
        $this->initConfig();
    }

    private function initConfig(): void
    {
        \Midtrans\Config::$serverKey = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');
        \Midtrans\Config::$isSanitized = config('midtrans.is_sanitized');
        \Midtrans\Config::$is3ds = config('midtrans.is_3ds');
    }

    /**
     * Create Snap token for a booking.
     * Returns mock token if Midtrans keys not configured.
     */
    public function createSnapToken(Booking $booking): string
    {
        $booking->loadMissing(['movie', 'studio', 'user', 'bookingSeats.seat']);

        if (empty(config('midtrans.server_key')) || empty(config('midtrans.client_key'))) {
            return $this->mockSnapToken($booking);
        }

        $params = [
            'transaction_details' => [
                'order_id' => $booking->code,
                'gross_amount' => (int) $booking->total_price,
            ],
            'customer_details' => [
                'first_name' => $booking->user->name,
                'email' => $booking->user->email,
                'phone' => $booking->user->phone,
            ],
            'item_details' => $booking->bookingSeats->map(function ($bs) {
                return [
                    'id' => $bs->seat->id,
                    'price' => (int) $bs->price,
                    'quantity' => 1,
                    'name' => "{$booking->movie->title} - {$bs->seat->label}",
                ];
            })->toArray(),
            'custom_expiry' => [
                'order_time' => now()->format('Y-m-d H:i:s O'),
                'expiry_duration' => 15,
                'unit' => 'minute',
            ],
        ];

        try {
            return Snap::getSnapToken($params);
        } catch (\Exception $e) {
            Log::error('Midtrans Snap token error: '.$e->getMessage());
            return $this->mockSnapToken($booking);
        }
    }

    /**
     * Mock snap token for development without Midtrans keys.
     */
    private function mockSnapToken(Booking $booking): string
    {
        return 'mock-snap-token-'.$booking->code.'-'.now()->timestamp;
    }

    /**
     * Get Midtrans client key for frontend.
     */
    public function getClientKey(): ?string
    {
        return config('midtrans.client_key');
    }

    /**
     * Check if Midtrans is properly configured.
     */
    public function isConfigured(): bool
    {
        return !empty(config('midtrans.server_key')) && !empty(config('midtrans.client_key'));
    }
}
