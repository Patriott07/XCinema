<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Services\MidtransService;
use Illuminate\Console\Command;

class ExpireBookings extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Tandai booking pending yang melewati batas pembayaran sebagai expired dan gagalkan transaksi Midtrans.';

    public function handle(MidtransService $midtrans): int
    {
        $stale = Booking::where('status', Booking::STATUS_PENDING)
            ->where('created_at', '<', now()->subMinutes(Booking::PAYMENT_EXPIRY_MINUTES))
            ->get();

        $expired = 0;
        foreach ($stale as $booking) {
            $midtrans->expireTransaction($booking->booking_code);
            $booking->update(['status' => Booking::STATUS_EXPIRED]);
            $expired++;
        }

        $this->info("{$expired} booking ditandai expired.");

        return self::SUCCESS;
    }
}