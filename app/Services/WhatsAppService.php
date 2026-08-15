<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function isConfigured(): bool
    {
        return (bool) config('whatsapp.fonnte.token');
    }

    public function sendMessage(string $target, string $message, ?string $mediaUrl = null): bool
    {
        if (! $this->isConfigured()) {
            Log::debug('WhatsApp tidak terkonfigurasi, pesan dilewati.');

            return false;
        }

        try {
            $response = Http::timeout((int) config('whatsapp.fonnte.timeout'))
                ->withHeaders(['Authorization' => config('whatsapp.fonnte.token')])
                ->asForm()
                ->post(config('whatsapp.fonnte.base_url').'/send', array_filter([
                    'target' => $target,
                    'message' => $message,
                    'url' => $mediaUrl,
                ], fn ($value) => $value !== null));

            if ($response->successful() && data_get($response->json(), 'status') === true) {
                return true;
            }

            Log::warning('WhatsApp gagal dikirim: '.$response->body());

            return false;
        } catch (\Throwable $e) {
            Log::error('WhatsApp error: '.$e->getMessage());

            return false;
        }
    }

    public function sendTicket(Booking $booking, ?string $mediaUrl = null): bool
    {
        if (blank($booking->customer_phone)) {
            return false;
        }

        return $this->sendMessage($booking->customer_phone, $this->ticketMessage($booking), $mediaUrl);
    }

    public function ticketMessage(Booking $booking): string
    {
        $booking->loadMissing(['showtime.movie', 'showtime.studio', 'bookingSeats.seat', 'bookingSnacks']);

        $showtime = $booking->showtime;
        $seats = $booking->bookingSeats->map(fn ($bs) => $bs->seat_label ?: $bs->seat->seat_number)->implode(', ');
        $snacks = $booking->bookingSnacks
            ->map(fn ($bs) => $bs->snack->name.' x'.$bs->quantity)
            ->implode(', ');

        $lines = [
            'TIKET E-CINEMA - PEMBAYARAN LUNAS',
            '=================================',
            'Kode Booking : '.$booking->booking_code,
            'Film         : '.$showtime->movie->title,
            'Studio       : '.$showtime->studio->name,
            'Jadwal       : '.$showtime->show_date->format('d M Y').' '.$showtime->start_time.' - '.$showtime->end_time.' WIB',
            'Kursi        : '.($seats ?: '-'),
        ];

        if ($booking->hasSnacks()) {
            $lines[] = 'F&B          : '.($snacks ?: '-');
            $lines[] = 'Kode Ambil   : '.$booking->food_pickup_code;
        }

        $lines[] = 'Total        : Rp '.number_format($booking->total_amount, 0, ',', '.');
        $lines[] = '';
        $lines[] = 'Tunjukkan kode booking di loket. Selamat menonton!';

        return implode(PHP_EOL, $lines);
    }
}