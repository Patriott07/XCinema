<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct()
    {
        $this->initConfig();
    }

    private function initConfig(): void
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = config('midtrans.is_sanitized');
        Config::$is3ds = config('midtrans.is_3ds');
    }

    /**
     * Create Snap token for a booking.
     * Returns mock token if Midtrans keys not configured.
     */
    public function createSnapToken(Booking $booking): string
    {
        $booking->loadMissing(['showtime.movie', 'showtime.studio', 'user', 'bookingSeats.seat', 'bookingSnacks']);

        if (empty(config('midtrans.server_key')) || empty(config('midtrans.client_key'))) {
            return $this->mockSnapToken($booking);
        }

        $itemDetails = $booking->bookingSeats->map(function ($bs) use ($booking) {
            return [
                'id' => (string) $bs->seat->id,
                'price' => (int) $bs->price_at_purchase,
                'quantity' => 1,
                'name' => "{$booking->showtime->movie->title} - {$bs->seat->label}",
            ];
        });

        $itemDetails = $itemDetails->concat($booking->bookingSnacks->map(function ($bsnack) {
            return [
                'id' => 'snack-'.$bsnack->snack_id,
                'price' => (int) $bsnack->price_at_purchase,
                'quantity' => (int) $bsnack->quantity,
                'name' => $bsnack->snack_name,
            ];
        }));

        $params = [
            'transaction_details' => [
                'order_id' => $booking->booking_code,
                'gross_amount' => (int) $booking->total_amount,
            ],
            'customer_details' => [
                'first_name' => $booking->user->name,
                'email' => $booking->user->email,
                'phone' => $booking->user->phone,
            ],
            'item_details' => $itemDetails->toArray(),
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
        return 'mock-snap-token-'.$booking->booking_code.'-'.now()->timestamp;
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
        return ! empty(config('midtrans.server_key')) && ! empty(config('midtrans.client_key'));
    }

    /**
     * Gagalkan transaksi Midtrans (expire) agar user tidak bisa menyelesaikan
     * pembayaran setelah melewati batas waktu. Mengembalikan false jika lemparan
     * exception (mis. transaksi sudah settlement) — tidak fatal.
     */
    public function expireTransaction(string $orderId): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            Transaction::expire($orderId);

            return true;
        } catch (\Exception $e) {
            Log::warning("Midtrans expire gagal {$orderId}: ".$e->getMessage());

            return false;
        }
    }
}
