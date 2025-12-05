<?php
namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Chalet;
use App\Models\ChaletBooking;
use App\Notifications\BookingNotification;
use App\Notifications\SimpleBookingNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ChaletBookingController extends Controller
{

  public function store(Request $request)
{
    $user = auth()->user();

    $request->validate([
        'chalet_id' => 'required|exists:chalets,id',
        'start_date' => 'required|date|after_or_equal:today',
        'end_date' => 'required|date|after:start_date',
        'number_of_participants' => 'required|integer|min:1',
    ]);

    $start = Carbon::parse($request->start_date);
    $end = Carbon::parse($request->end_date);
    $nights = $start->diffInDays($end);

    if ($nights <= 0) {
        return response()->json(['message' => 'مدة الحجز يجب أن تكون ليلة واحدة على الأقل'], 400);
    }

    $chalet = Chalet::findOrFail($request->chalet_id);

    if ($chalet->approval_status !== 'approved') {
        return response()->json([
            'message' => 'الشاليه غير متاح للحجز حالياً لأنه بانتظار موافقة الإدارة'
        ], 400);
    }

    // التحقق من وجود حجز متداخل
    $isReserved = DB::table('chalet_bookings')
        ->join('bookings', 'chalet_bookings.booking_id', '=', 'bookings.id')
        ->where('chalet_bookings.chalet_id', $chalet->id)
        ->where(function ($q) use ($start, $end) {
            $q->whereBetween('chalet_bookings.start_date', [$start, $end->copy()->subDay()])
              ->orWhereBetween('chalet_bookings.end_date', [$start->copy()->addDay(), $end])
              ->orWhere(function ($q2) use ($start, $end) {
                  $q2->where('chalet_bookings.start_date', '<=', $start)
                     ->where('chalet_bookings.end_date', '>=', $end);
              });
        })
        ->exists();

    if ($isReserved) {
        return response()->json(['message' => 'الشاليه محجوز ضمن الفترة المختارة.'], 409);
    }

    $total = $nights * $chalet->price_per_night;
    $deposit = $total / 2;

    DB::beginTransaction();
    try {
        $booking = Booking::create([
            'user_id' => $user->id,
            'booking_date' => now(),
            'total_amount' => $total,
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        DB::table('chalet_bookings')->insert([
            'chalet_id' => $chalet->id,
            'booking_id' => $booking->id,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'number_of_participants' => $request->number_of_participants,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::commit();

$user = $booking->user;

    $user->notify(new BookingNotification($booking));

        return response()->json([
            'message' => 'تم إنشاء الحجز، يرجى دفع على الأقل نصف المبلغ لتثبيته',
            'booking_id' => $booking->id,
            'chalet_name' => $chalet->name,
            'total_amount' => $total,
            'deposit_amount' => $deposit,
            'nights' => $nights
        ], 201);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'فشل في إنشاء الحجز',
            'error' => $e->getMessage()
        ], 500);
    }
}


public function adminOwnerShare($bookingId)
{
    // نجيب الحجز مع الشاليه ومالكه والمستخدم يلي حجز
    $booking = Booking::with(['chalets.owner', 'user'])->find($bookingId);

    if (!$booking || $booking->chalets->isEmpty()) {
        return response()->json(['message' => 'الحجز أو الشاليه غير موجود'], 404);
    }

    $chalet = $booking->chalets->first(); // إذا الحجز مرتبط بشاليه واحد فقط

    // السماح فقط إذا يلي طالب هو مالك الشاليه أو الأدمن
    if (Auth::id() != $chalet->owner_id && Auth::user()->role != 'admin') {
        return response()->json(['message' => 'غير مسموح لك بالوصول لهذه البيانات'], 403);
    }

    // حساب النسب
    $totalAmount = $booking->total_amount;
    $adminShare = round($totalAmount * 0.10, 2);   // 10%
    $ownerShare = round($totalAmount * 0.90, 2);   // 90%

    return response()->json([
        'message' => 'تم حساب النسب بنجاح',
        'total_amount' => $totalAmount,
        'admin_share' => $adminShare,
        'owner_share' => $ownerShare,
        'chalet_name' => $chalet->name,
        'chalet_owner_id' => $chalet->owner->id,
        'chalet_owner_name' => $chalet->owner->name,
        'booked_by_user_id' => $booking->user->id,
        'booked_by_user_name' => $booking->user->name,
    ]);
}

public function ownerBookings()
{
    $user = auth()->user();

    if ($user->role !== 'chalet_owner') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    // جيب IDs كل الشاليهات تبع هالمالك
    $chaletIds = Chalet::where('owner_id', $user->id)->pluck('id');

    // جيب كل الحجوزات المرتبطة بهالشاليهات
    $bookings = Booking::whereHas('chalets', function ($query) use ($chaletIds) {
        $query->whereIn('chalets.id', $chaletIds);
    })
    ->with(['user', 'chalets']) // هيك بتجيب كمان معلومات المستخدم و الشاليه
    ->get();

    return response()->json($bookings);
}



public function cancel($id)
{
    $chaletBooking = ChaletBooking::with(['booking', 'chalet'])->find($id);

    if (!$chaletBooking) {
        return response()->json(['message' => 'الحجز غير موجود'], 404);
    }

    $user = auth()->user();

    // السماح فقط لصاحب الحجز أو الأدمن
    if ($chaletBooking->booking->user_id != $user->id && $user->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح لك بإلغاء هذا الحجز'], 403);
    }

    $chalet = $chaletBooking->chalet;

    // حساب عدد الليالي
    $start = Carbon::parse($chaletBooking->start_date);
    $end = Carbon::parse($chaletBooking->end_date);
    $nights = $start->diffInDays($end);

    $originalAmount = $chalet->price_per_night * $nights * $chaletBooking->number_of_participants;
    $refundedAmount = round($originalAmount * 0.7, 2); // استرجاع 70%

    DB::beginTransaction();
    try {
        // حذف الحجز الخاص بالشاليه
        $chaletBooking->delete();

        // تحديث حالة الحجز العام
        $chaletBooking->booking->update([
            'status' => 'canceled',
        ]);

        DB::commit();

        return response()->json([
            'message' => 'تم إلغاء الحجز. تم خصم 30% من المبلغ.',
            'عدد_الليالي' => $nights,
            'المبلغ_المدفوع' => $originalAmount,
            'المبلغ_المسترد' => $refundedAmount,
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


