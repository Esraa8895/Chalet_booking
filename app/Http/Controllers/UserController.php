<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\Chalet;
use App\Models\Restaurant;
use App\Models\RestaurantBooking;
use App\Models\Trip;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\TripBooking;
use App\Notifications\AdminApprovalRequest;

class UserController extends Controller
{

    public function GetUsers(Request $request)
    {
        if (auth()->user()->role !== 'admin' && auth()->user()->role != 'editor') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $users = User::paginate($request->input('limit', 10));
        return response()->json($users);
    }




public function search(Request $request)
{
    $query = $request->input('name');

    // بحث بالشاليهات
    $chalets = Chalet::select('id', 'name', 'price_per_night', 'location','description')
        ->where('name', 'like', "%$query%")
        ->get();

    $trips = Trip::select('id', 'name', 'price', 'location','description','trip_type','start_date','end_date')
        ->where('name', 'like', "%$query%")
        ->get();

    $restaurants = Restaurant::select('id', 'name', 'location','opening_time','closing_time','cuisine_type','contact_number')
        ->where('name', 'like', "%$query%")
        ->get();

    return response()->json([
        'chalets' => $chalets,
        'trips' => $trips,
        'restaurants' => $restaurants,
    ]);
}



public function requestChaletOwner()
{
    $user = auth()->user();

    if ($user->role === 'chalet_owner') {
        return response()->json(['message' => 'أنت بالفعل مالك شاليه'], 400);
    }

    if ($user->is_owner_request) {
        return response()->json(['message' => 'تم تقديم طلب مسبقاً، نرجو الانتظار'], 400);
    }

    $user->is_owner_request = true;
    $user->save();

    // إرسال إشعار للأدمن
    $admins = User::where('role', 'admin')->get();
    foreach ($admins as $admin) {
        $admin->notify(new AdminApprovalRequest('user', $user->name, $user->id));
    }

    return response()->json(['message' => 'تم إرسال طلبك لتصبح مالك شاليه، بانتظار موافقة الإدارة']);
}



public function requestPartner()
{
    $user = auth()->user();

    if ($user->role === 'partner') {
        return response()->json(['message' => 'أنت بالفعل مالك المطعم'], 400);
    }

    if ($user->is_partner_request) {
        return response()->json(['message' => 'تم تقديم طلب مسبقاً، نرجو الانتظار'], 400);
    }

    $user->is_partner_request = true;
    $user->save();

    // إرسال إشعار للأدمن
    $admins = User::where('role', 'admin')->get();
    foreach ($admins as $admin) {
        $admin->notify(new AdminApprovalRequest('user', $user->name, $user->id));
    }

    return response()->json(['message' => 'تم إرسال طلبك لتصبح شريك ، بانتظار موافقة الإدارة']);
}

    //لتعديل المستخدم لبياناته
    public function updateProfile(Request $request)
    {
        $user = auth()->user(); // المستخدم الحالي

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'password' => 'sometimes|min:6',
            'phone_number' => 'nullable|string|max:15',
            'address' => 'nullable|string',
        ]);

        $user->fill($request->except('password'));

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return response()->json([
            'message' => 'تم تحديث بياناتك بنجاح',
            'user' => $user
        ]);


    }


    public function profile()
    {
        $user = auth()->user();

        $bookingCount = Booking::where('user_id', $user->id)->count();

        return response()->json([
            'message' => 'بيانات البروفايل',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'address' => $user->address,
                'role' => $user->role,
                'is_owner_request' => (bool) $user->is_owner_request,
                'is_partner_request' => (bool) $user->is_partner_request,
                'booking_count' => $bookingCount,
            ]
        ]);
    }


public function myBookings()
{
    $user = auth()->user();

    // جلب جميع حجوزات المستخدم مع البيانات المرتبطة
    $bookings = $user->bookings()->with([
        'chaletBookings.chalet',
        'tripBookings.trip',
        'restaurantBookings.restaurant'
    ])->get();

    $allBookings = $bookings->map(function($booking) {
        $results = [];

        // حجوزات الشاليه
        foreach ($booking->chaletBookings as $chaletBooking) {
            $results[] = [
                'type' => 'chalet',
                'booking_id' => $booking->id,
                'name' => optional($chaletBooking->chalet)->name,
                'booking_date' => $chaletBooking->start_date,
                'status' => $booking->status,
                'payment_status' => $booking->payment_status,
                'created_at' => $booking->created_at->format('Y-m-d H:i'),
            ];
        }

        // حجوزات المطاعم
        foreach ($booking->restaurantBookings as $restaurantBooking) {
            $results[] = [
                'type' => 'restaurant',
                'booking_id' => $booking->id,
                'name' => optional($restaurantBooking->restaurant)->name,
                'booking_date' => $restaurantBooking->booking_date,
                'booking_time' => $restaurantBooking->booking_time,
                'number_of_people' => $restaurantBooking->number_of_people,
                'status' => $booking->status,
                'payment_status' => $booking->payment_status,
                'created_at' => $booking->created_at->format('Y-m-d H:i'),
            ];
        }

        // حجوزات الرحلات
    // حجوزات الرحلات
foreach ($booking->tripBookings as $tripBooking) {
    $results[] = [
        'type' => 'trip',
        'booking_id' => $booking->id,
        'trip_booking_id' => $tripBooking->id, // 👍 مميز
        'name' => optional($tripBooking->trip)->name,
        'booking_date' => $tripBooking->created_at->format('Y-m-d'),
        'status' => $booking->status,
        'payment_status' => $booking->payment_status,
        'total_amount' => $booking->total_amount,
        'created_at' => $booking->created_at->format('Y-m-d H:i'),
    ];
}


        return $results;
    })->flatten(1); // دمج كل الحجوزات في مصفوفة واحدة

// تمييز حسب (النوع + sub_id) بدل booking_id
$allBookings = $allBookings->unique(function($item) {
    return $item['type'].'-'.$item['name'];
})->values();

    // ترتيب من الأحدث للأقدم
    $allBookings = $allBookings->sortByDesc('created_at')->values();

    return response()->json([
        'message' => 'جميع حجوزاتك',
        'bookings' => $allBookings
    ]);
}



}
