<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Trip;
use Illuminate\Http\Request;
use \App\Models\TripBooking;

class TripBookController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'trip_id' => 'required|exists:trips,id',
            'number_of_participants' => 'required|integer|min:1',
        ]);

        $trip = Trip::find($request->trip_id);

        $alreadyBooked = TripBooking::where('trip_id', $trip->id)
            ->sum('number_of_participants');

        $availableSeats = $trip->capacity - $alreadyBooked;

        if ($request->number_of_participants > $availableSeats) {
            return response()->json([
                'message' => 'لا توجد مقاعد كافية، المتاح حالياً فقط ' . $availableSeats . ' أشخاص.',
            ], 400);
        }
        $totalAmount = $trip->price * $request->number_of_participants;
        // إنشاء الحجز العام
        $booking = Booking::create([
            'user_id' => auth()->id(),
            'type' => 'trip',
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'booking_date' => now(),
            'total_amount' => $totalAmount,
        ]);

        // إنشاء حجز الرحلة (ربطه مع الحجز العام)
        $tripBooking = TripBooking::create([
            'trip_id' => $trip->id,
            'booking_id' => $booking->id,
            'number_of_participants' => $request->number_of_participants,
        ]);

        return response()->json([
            'message' => 'تم حجز الرحلة بنجاح',
            'booking' => $booking,
            'trip_name' => $trip->name,
            'total_amount' => $totalAmount,
            'trip_booking' => $tripBooking,
        ]);
    }


    public function cancel($id)
    {
        $booking = TripBooking::find($id);

        if (!$booking) {
            return response()->json(['message' => 'الحجز غير موجود'], 404);
        }

        $user = auth()->user();

        // السماح فقط لصاحب الحجز أو الأدمن
        if ($booking->booking->user_id != $user->id && $user->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح لك بإلغاء هذا الحجز'], 403);
        }

        $trip = $booking->trip;

        $originalAmount = $trip->price * $booking->number_of_participants;
        $refundedAmount = $originalAmount * 0.3;

        // حذف الحجز
        $booking->delete();

        return response()->json([
            'message' => 'تم إلغاء الحجز. تم خصم 30% من المبلغ.',
            'المبلغ_المدفوع' => $originalAmount,
            'المبلغ_المسترد' => $refundedAmount
        ]);
    }



public function partnerBookings()
{
    $user = auth()->user();

    if ($user->role !== 'partner') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $tripIds = Trip::where('partner_id', $user->id)->pluck('id');

    $bookings = Booking::whereHas('tripBookings', function ($query) use ($tripIds) {
        $query->whereIn('trip_id', $tripIds);
    })
    ->with([
        'user',
        'tripBookings.trip'
    ])
    ->get();

    $result = $bookings->map(function ($booking) {
        return [
            'booking_id' => $booking->id,
            'user_id' => $booking->user_id,
            'user_name' => $booking->user->name,
            'trip_name' => $booking->tripBookings->first()->trip->name ?? null,
            'status' => $booking->status,
            'payment_status' => $booking->payment_status,
            'total_amount' => $booking->total_amount,
            'created_at' => $booking->created_at,
        ];
    });

    return response()->json($result);
}

}
