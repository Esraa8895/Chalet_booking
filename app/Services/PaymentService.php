<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Exception;

class PaymentService
{
    // نسبة العربون حسب نوع الحجز
    protected $depositPercentages = [
        'App\Models\ChaletBooking'     => 0.5, // 50%
        'App\Models\RestaurantBooking' => 0.2, // 20% فقط إذا مطلوب
        'App\Models\TripBooking'       => 1.0, // دفع كامل غالباً
    ];

    public function processPayment($bookingModel, ?float $amount, string $method, bool $isDeposit = false)
    {
        $bookingType = get_class($bookingModel);
        $depositPercentage = $this->depositPercentages[$bookingType] ?? 1.0;

        if ($amount === null) {
            $amount = $isDeposit
                ? $bookingModel->total_amount * $depositPercentage
                : $bookingModel->total_amount;
        }

        if ($amount <= 0) {
            throw new \Exception("المبلغ غير صالح");
        }

        return DB::transaction(function () use ($bookingModel, $amount, $method) {
            $payment = Payment::create([
                'booking_type'   => get_class($bookingModel),
                'booking_id'     => $bookingModel->id,
                'amount'         => $amount,
                'payment_method' => $method,
                'status'         => $amount >= $bookingModel->total_amount ? 'paid' : 'partial',
                'payment_date'   => now(),
            ]);

            $totalPaid = Payment::where('booking_type', get_class($bookingModel))
                                ->where('booking_id', $bookingModel->id)
                                ->sum('amount');

            $bookingModel->update([
                'payment_status' => $totalPaid >= $bookingModel->total_amount ? 'paid' : 'partial',
               
            ]);

            return $payment;
        });
    }


    public function refundDeposit($bookingModel)
    {
        $bookingType = get_class($bookingModel);
        $depositPercentage = $this->depositPercentages[$bookingType] ?? 1.0;

        $deposit = $bookingModel->total_amount * $depositPercentage;

        Payment::create([
            'booking_type'   => $bookingType,
            'booking_id'     => $bookingModel->id,
            'amount'         => -$deposit, // بالسالب عشان يبين استرجاع
            'payment_method' => 'refund',
            'status'         => 'refunded',
            'payment_date'   => now(),
        ]);

        return $deposit;
    }
}
