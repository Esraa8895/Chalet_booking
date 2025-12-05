<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Chalet;
use Illuminate\Http\Request;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{

 public function index()
{
   $bookings = Booking::with([
    'user',
    'payments',
    'chaletBookings.chalet',
    'restaurantBookings.restaurant',
    'tripBookings.trip'
])->get();

    $result = $bookings->map(function ($booking) {
        $type = null;
        $name = null;

       if ($booking->chaletBookings && $booking->chaletBookings->count() > 0) {
    $type = 'chalet';
    $name = $booking->chaletBookings->first()->chalet->name ?? null;
} elseif ($booking->restaurantBookings && $booking->restaurantBookings->count() > 0) {
    $type = 'مطعم';
    $name = $booking->restaurantBookings->first()->restaurant->name ?? null;
} elseif ($booking->tripBookings && $booking->tripBookings->count() > 0) {
    $type = 'رحلة';
    $name = $booking->tripBookings->first()->trip->name ?? null;
}


        $paidAmount = $booking->payments->sum('amount');
        $remainingAmount = max($booking->total_amount - $paidAmount, 0);

        return [
            'booking_id' => $booking->id,
            'booking_type' => $type,
            'item_name' => $name,
            'user_name' => $booking->user->name,
            'status' => $booking->status,
            'payment_status' => $booking->payment_status,
            'total_amount' => $booking->total_amount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'created_at' => $booking->created_at,
        ];
    });

    return response()->json($result, 200);
}



    public function show($id)
{
   $booking = Booking::with([
    'user',
    'payments',
    'chaletBookings.chalet',
    'restaurantBookings.restaurant',
    'tripBookings.trip'
])->get();
    if (!$booking) {
        return response()->json(['message' => 'الحجز غير موجود'], 404);
    }

    $type = null;
    $name = null;

    if ($booking->chaletBookings->isNotEmpty()) {
    $type = 'شاليه';
    $name = $booking->chaletBookings->first()->chalet->name ?? null;
} elseif ($booking->restaurantBookings->isNotEmpty()) {
    $type = 'مطعم';
    $name = $booking->restaurantBookings->first()->restaurant->name ?? null;
} elseif ($booking->tripBookings->isNotEmpty()) {
    $type = 'رحلة';
    $name = $booking->tripBookings->first()->trip->name ?? null;
}


    // حساب المدفوع والباقي
    $paidAmount = $booking->payments->sum('amount');
    $remainingAmount = max($booking->total_amount - $paidAmount, 0);

    return response()->json([
        'booking_id' => $booking->id,
        'booking_type' => $type,
        'item_name' => $name,
        'user_name' => $booking->user->name,
        'status' => $booking->status,
        'payment_status' => $booking->payment_status,
        'total_amount' => $booking->total_amount,
        'paid_amount' => $paidAmount,
        'remaining_amount' => $remainingAmount,
        'created_at' => $booking->created_at,
    ], 200);
}




    public function update(Request $request, $id)
    {
        $booking = Booking::find($id);

        if (!$booking) {
            return response()->json(['message' => 'الحجز غير موجود'], 404);
        }

        $validator = Validator::make($request->all(), [
            'booking_date' => 'sometimes|date',
            'status' => 'sometimes|in:pending,confirmed,canceled',
        ]);

        if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 400);
        }

        $booking->update($request->only(['booking_date', 'status']));

        return response()->json(['message' => 'تم تحديث الحجز بنجاح', 'booking' => $booking], 200);
    }



    public function destroy($id)
    {
        $booking = Booking::find($id);

        if (!$booking) {
            return response()->json(['message' => 'الحجز غير موجود'], 404);
        }

        $booking->delete();
//في حال تم الألغاء رح يتم حذف 50% من الرعبون
        return response()->json(['message' => 'تم حذف الحجز بنجاح'], 200);
    }


    public function addPayment(Request $request, $id)
    {
        $booking = Booking::find($id);

        if (!$booking) {
            return response()->json(['message' => 'الحجز غير موجود'], 404);
        }

        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        DB::beginTransaction();
        try {

            $payment = Payment::create([
                'booking_id' => $booking->id,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'status' => 'paid',
                'payment_date' => now(),
            ]);

            $totalPaid = Payment::where('booking_id', $booking->id)->sum('amount');

            if ($totalPaid >= $booking->total_amount) {
                $booking->update(['payment_status' => 'paid']);
            } else {
                $booking->update(['payment_status' => 'partial']);
            }

            DB::commit();
            return response()->json(['message' => 'تمت إضافة الدفعة بنجاح', 'payment' => $payment], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'حدث خطأ أثناء معالجة الدفعة', 'error' => $e->getMessage()], 500);
        }
    }


    public function countBookings()
{
 $count = Booking::count();

    return response()->json([
        'bookings_count' => $count
    ], 200);
}


}

