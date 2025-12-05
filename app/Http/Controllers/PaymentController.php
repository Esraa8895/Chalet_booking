<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Validator;
use App\Models\ChaletBooking;
use App\Models\Payment;
use App\Models\RestaurantBooking;
use App\Models\TripBooking;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }




public function pay(Request $request)
{
    $validator = Validator::make($request->all(), [
        'booking_id'     => 'required|integer',
        'amount'         => 'required|numeric|min:1',
        'payment_method' => 'required|in:cash,credit_card,bank_transfer',
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 400);
    }

    $user = auth()->user();
    $bookingId = $request->booking_id;

    // جلب الحجز
    $mainBooking = Booking::where('id', $bookingId)
                    ->where('user_id', $user->id)
                    ->first();

    if (!$mainBooking) {
        return response()->json(['message' => 'الحجز غير موجود أو غير مرتبط بالمستخدم'], 404);
    }

    // جلب chalet_booking المرتبط
    $chaletBooking = ChaletBooking::where('booking_id', $mainBooking->id)
                        ->with('chalet')
                        ->first();

    if (!$chaletBooking || !$chaletBooking->chalet) {
        return response()->json(['message' => 'الشاليه غير موجود للحجز'], 404);
    }

    // التحقق من آخر يوم لدفع المبلغ الكامل
    $deadline = Carbon::parse($chaletBooking->start_date)->subDay();
    if (Carbon::today()->gt($deadline)) {
        return response()->json([
            'message' => 'انتهت المهلة لدفع المبلغ الكامل لتثبيت الحجز. يرجى التواصل مع الإدارة.'
        ], 400);
    }

    // مجموع المدفوعات السابقة
    $paidAmountBefore = Payment::where('booking_id', $mainBooking->id)
                        ->where('booking_type', 'chalet')
                        ->sum('amount');

    // منع الدفع إذا المستخدم حاول دفع أكثر من المبلغ الكلي
    if ($paidAmountBefore + $request->amount > $mainBooking->total_amount) {
        return response()->json([
            'message' => "المبلغ المطلوب أكبر من المبلغ المتبقي للحجز."
        ], 400);
    }

    // تحديد الدفعة الجديدة
    $paymentAmount = min($request->amount, $mainBooking->total_amount - $paidAmountBefore);

    // مجموع المدفوعات بعد إضافة الدفعة الجديدة
    $paidAmountAfter = $paidAmountBefore + $paymentAmount;

    // نصف المبلغ المطلوب كدفعة تثبيت
    $deposit = $mainBooking->total_amount / 2;

    // التحقق من دفع نصف المبلغ على الأقل
    if ($paidAmountAfter < $deposit) {
        return response()->json([
            'message' => "يجب دفع نصف المبلغ على الأقل ($deposit) لتثبيت الحجز."
        ], 400);
    }

    // تحديد حالة الحجز بعد الدفع
    if ($paidAmountAfter >= $mainBooking->total_amount) {
        $paymentStatus = 'completed';
        $mainBooking->payment_status = 'paid';
        $mainBooking->status = 'confirmed';
        $message = 'تم دفع كامل المبلغ وتم تثبيت الحجز';
    } else {
        $paymentStatus = 'partial';
        $mainBooking->payment_status = 'partial';
        $mainBooking->status = 'pending';
        $message = 'تم دفع جزء من المبلغ لتثبيت الحجز';
    }

    // تسجيل الدفع
    $payment = Payment::create([
        'booking_id'    => $mainBooking->id,
        'booking_type'  => 'chalet',
        'amount'        => $paymentAmount,
        'payment_method'=> $request->payment_method,
        'status'        => $paymentStatus,
        'payment_date'  => now(),
    ]);

    $mainBooking->save();

    // الرد النهائي
    return response()->json([
        'message' => $message,
        'paid_amount' => $paidAmountAfter,
        'remaining_amount' => $mainBooking->total_amount - $paidAmountAfter,
        'payment' => $payment,
        'chalet' => [
            'id' => $chaletBooking->chalet->id,
            'name' => $chaletBooking->chalet->name
        ]
    ], 201);
}


public function cancelBooking($id)
{
    $user = auth()->user();

    // جلب الحجز مع المدفوعات
    $booking = Booking::with('payments')->where('id', $id)
                ->where('user_id', $user->id)
                ->first();

    if (!$booking) {
        return response()->json(['message' => 'الحجز غير موجود'], 404);
    }

    if ($booking->status === 'canceled') {
        return response()->json(['message' => 'الحجز ملغي مسبقًا'], 400);
    }

    DB::beginTransaction();

    try {
        // تحديث حالة الحجز
        $booking->update(['status' => 'canceled']);

        // مجموع المدفوعات
        $totalPaid = $booking->payments()->where('booking_type', 'chalet')->sum('amount');

        $refundAmount = $totalPaid;

        // إذا دفع المستخدم أكثر من نصف المبلغ الكلي للحجز → خصم 30%
        if ($totalPaid > $booking->total_amount / 2) {
            $refundAmount = $totalPaid * 0.7; // خصم 30%
        }

        DB::commit();

        return response()->json([
            'message' => $totalPaid > $booking->total_amount / 2
                            ? 'تم إلغاء الحجز وتم خصم 30٪ من المبلغ المدفوع'
                            : 'تم إلغاء الحجز، وتم إعادة كامل المبلغ المدفوع',
            'refund_amount' => $refundAmount
        ], 200);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'حدث خطأ أثناء إلغاء الحجز',
            'error' => $e->getMessage()
        ], 500);
    }
}


// App\Http\Controllers\PaymentController.php

public function index()
{
    $user = auth()->user();

    if ($user->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $payments = \App\Models\Payment::with([
        'booking.user',         // معلومات المستخدم يلي عامل الحجز
        'booking.chaletBookings.chalet',   // حجوزات الشاليهات مع تفاصيل الشاليه
        'booking.restaurantBookings.restaurant', // حجوزات المطاعم مع تفاصيل المطعم
        'booking.tripBookings.trip'        // حجوزات الرحلات مع تفاصيل الرحلة
    ])
    ->orderBy('payment_date', 'desc')
    ->get();

    return response()->json($payments);
}




public function bookingPayments($bookingId)
{
    $user = auth()->user();


    $booking = Booking::with('payments')->find($bookingId);

    if (!$booking) {
        return response()->json(['message' => 'الحجز غير موجود'], 404);
    }

    if ($user->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    return response()->json([
        'booking_id' => $booking->id,
        'total_amount' => $booking->total_amount,
        'status' => $booking->status,
        'payment_status' => $booking->payment_status,
        'payments' => $booking->payments()->orderBy('payment_date', 'desc')->get()
    ]);
}


}
