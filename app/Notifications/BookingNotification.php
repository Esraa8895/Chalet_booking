<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BookingNotification extends Notification
{
    use Queueable;

    private $booking;

    public function __construct($booking)
    {
        $this->booking = $booking;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        return [
            'message' => 'تم تثبيت حجزك بنجاح.',
            'booking_id' => $this->booking->id,
            'booking_date' => $this->booking->booking_date,
            'payment_status' => $this->booking->payment_status,
        ];
    }
}
