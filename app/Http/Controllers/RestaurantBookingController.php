<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Restaurant;
use App\Models\RestaurantBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RestaurantBookingController extends Controller
{


public function store(Request $request)
{
    // 1. Validation
    $request->validate([
        'restaurant_id'    => 'required|exists:restaurants,id',
        'booking_date'     => 'required|date|after_or_equal:today',
        'booking_time'     => 'required',
        'number_of_people' => 'required|integer|min:1',
    ]);

    $restaurant = Restaurant::find($request->restaurant_id);

    // 2. حساب عدد الأشخاص المحجوزين بنفس الوقت
    $alreadyBooked = \App\Models\RestaurantBooking::where('restaurant_id', $restaurant->id)
        ->where('booking_date', $request->booking_date)
        ->where('booking_time', $request->booking_time)
        ->sum('number_of_people');

    $availableSeats = $restaurant->capacity - $alreadyBooked;

    if ($request->number_of_people > $availableSeats) {
        return response()->json([
            'message' => 'لا توجد طاولات كافية، المتاح حالياً فقط ' . $availableSeats . ' أشخاص.',
        ], 400);
    }

    // 3. حساب table_number تلقائي (حسب اليوم فقط)
    $lastTable = \App\Models\RestaurantBooking::where('restaurant_id', $restaurant->id)
        ->where('booking_date', $request->booking_date)
        ->max('table_number');

    $assignedTable = ($lastTable ?? 0) + 1;

    // 4. المبلغ الإجمالي ثابت 5 دولار
    $totalAmount = 5;

    // 5. إنشاء الحجز العام
    $booking = Booking::create([
        'user_id' => auth()->id(),
        'type' => 'restaurant',
        'booking_date' => $request->booking_date,
        'total_amount' => $totalAmount,
    ]);

    // 6. إنشاء الحجز الخاص بالمطعم
    $restaurantBooking = RestaurantBooking::create([
        'restaurant_id'    => $restaurant->id,
        'booking_id'       => $booking->id,
        'booking_date'     => $request->booking_date,
        'booking_time'     => $request->booking_time,
        'number_of_people' => $request->number_of_people,
        'table_number'     => $assignedTable,
    ]);

    // 7. إعادة JSON بالنتيجة
    return response()->json([
        'message' => 'تم إرسال حجزك بنجاح',
        'table_number' => $assignedTable,
        'booking' => $booking,
        'restaurant_booking' => $restaurantBooking,
    ]);
}


// 3. الشريك (partner) يشوف حجوزات مطعمه
public function partnerBookings()
{
    $user = auth()->user();

    if ($user->role !== 'partner') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $restaurantIds = Restaurant::where('partner_id', $user->id)->pluck('id');

    $bookings = Booking::whereHas('restaurantBookings', function ($query) use ($restaurantIds) {
        $query->whereIn('restaurant_id', $restaurantIds);
    })
    ->with([
        'user',
        'restaurantBookings.restaurant'
    ])
    ->get();

    $result = $bookings->map(function ($booking) {
        return [
            'booking_id' => $booking->id,
            'user_id' => $booking->user_id,
            'user_name' => $booking->user->name,
            'restaurant_name' => $booking->restaurantBookings->first()->restaurant->name ?? null,
            'status' => $booking->status,
            'payment_status' => $booking->payment_status,
            'total_amount' => $booking->total_amount,
            'created_at' => $booking->created_at,
        ];
    });

    return response()->json($result);
}


    //  . الشريك يؤكد أو يرفض حجز (اختياري)
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,cancelled',
        ]);

        $booking = RestaurantBooking::find($id);
        if (!$booking) {
            return response()->json(['message' => 'الحجز غير موجود'], 404);
        }

        $booking->status = $request->status;
        $booking->save();

        return response()->json(['message' => 'تم تحديث حالة الحجز بنجاح']);
    }


public function cancel($id)
{
    $restaurantBooking = RestaurantBooking::with(['booking', 'restaurant'])->find($id);

    if (!$restaurantBooking) {
        return response()->json(['message' => 'الحجز غير موجود'], 404);
    }

    $user = auth()->user();

    // السماح فقط لصاحب الحجز أو الأدمن
    if ($restaurantBooking->booking->user_id != $user->id && $user->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح لك بإلغاء هذا الحجز'], 403);
    }

    $restaurant = $restaurantBooking->restaurant;



    DB::beginTransaction();
    try {

        $restaurantBooking->delete();

        // تحديث حالة الحجز العام
        $restaurantBooking->booking->update([
            'status' => 'canceled',
        ]);

        DB::commit();

        return response()->json([
            'message' => 'تم إلغاء الحجز.',
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'حدث خطأ أثناء إلغاء الحجز',
            'error' => $e->getMessage()
        ], 500);
    }
}

}
