<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Chalet;
use App\Models\Restaurant;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function approveChalet($id)
    {
        $admin = auth()->user();
        if ($admin->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }
        $chalet = Chalet::findOrFail($id);
        $chalet->approval_status = 'approved';
        $chalet->save();

        return response()->json(['message' => 'Chalet approved']);
    }

    public function rejectChalet($id)
    {
        $admin = auth()->user();
        if ($admin->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }
        $chalet = Chalet::findOrFail($id);
        $chalet->approval_status = 'rejected';
        $chalet->save();
        $chalet->delete();
    return response()->json(['message' => 'تم رفض الشاليه وحذفه بنجاح']);

    }

    public function pendingChalets()
    {
        $chalets = Chalet::where('approval_status', 'pending')->get();
        return response()->json($chalets);
    }

    public function getOwnerRequests()
{
    $admin = auth()->user();
    if ($admin->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $requests = User::where('is_owner_request', true)
                    ->where('role', 'user')
                    ->get();

    return response()->json($requests);
}
public function approveChaletOwner($id)
{
    $admin = auth()->user();

    if ($admin->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $user = User::find($id);

    if (!$user || $user->role !== 'user' || !$user->is_owner_request) {
        return response()->json(['message' => 'الطلب غير صالح أو المستخدم غير موجود'], 400);
    }

    $user->role = 'chalet_owner';
    $user->is_owner_request = false;
    $user->save();

    return response()->json(['message' => 'تمت الموافقة على الطلب وأصبح المستخدم مالك شاليه']);
}


public function rejectChaletOwner($id)
{
    $admin = auth()->user();

    if ($admin->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $user = User::find($id);

    if (!$user || $user->role !== 'user' || !$user->is_owner_request) {
        return response()->json(['message' => 'الطلب غير صالح أو المستخدم غير موجود'], 400);
    }

    $user->is_owner_request = false;
    $user->save();

    return response()->json(['message' => 'تم رفض الطلب وتمت إزالته من القائمة']);
}

public function downgradeToUser($id)
{
    $admin = auth()->user();
    $user = auth()->user();
    if ($admin->role !== 'admin'&& $user->id !== $id) {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $user = User::find($id);

    if (!$user || $user->role !== 'chalet_owner')  {
        return response()->json(['message' => 'المستخدم غير موجود أو ليس مالك شاليه'], 400);
    }

    $user->role = 'user';
    $user->is_owner_request = false;
    $user->save();

    return response()->json(['message' => 'تم تحويل المستخدم إلى مستخدم عادي بنجاح']);

}

public function notifications()
{
    $admin = auth()->user();

    if ($admin->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    return response()->json($admin->notifications);
}

//مالك المطعم

public function approvePartner($id)
{
    $admin = auth()->user();

    if ($admin->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $user = User::find($id);

    if (!$user || $user->role !== 'user' || !$user->is_partner_request) {
        return response()->json(['message' => 'الطلب غير صالح أو المستخدم غير موجود'], 400);
    }

    $user->role = 'partner';
    $user->is_partner_request = false;
    $user->save();

    return response()->json(['message' => 'تمت الموافقة على الطلب وأصبح المسخدم شريك']);
}

public function rejectPartner($id)
{
    $admin = auth()->user();

    if ($admin->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $user = User::find($id);

    if (!$user || $user->role !== 'user' || !$user->is_partner_request) {
        return response()->json(['message' => 'الطلب غير صالح أو المستخدم غير موجود'], 400);
    }

    $user->is_partner_request = false;
    $user->save();

    return response()->json(['message' => 'تم رفض الطلب وتمت إزالته من القائمة']);
}
//المطعم
 public function approveRestaurant($id)
    {
        $admin = auth()->user();
        if ($admin->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }
        $restaurant = Restaurant::findOrFail($id);
        $restaurant->approval_status = 'approved';
        $restaurant->save();

        return response()->json(['message' => 'restaurant approved']);
    }


     public function rejectRestaurant($id)
    {
        $admin = auth()->user();
        if ($admin->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }
        $restaurant = Restaurant::findOrFail($id);
        $restaurant->approval_status = 'rejected';
        $restaurant->save();

        return response()->json(['message' => 'Restaurant rejected']);
    }



    public function pendingRestaurants()
    {
        $Restaurants = Restaurant::where('approval_status', 'pending')->get();
        return response()->json($Restaurants);
    }




     public function approveTrip($id)
    {
        $admin = auth()->user();
        if ($admin->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }
        $trip = Trip::findOrFail($id);
        $trip->approval_status = 'approved';
        $trip->save();

        return response()->json(['message' => 'trip approved']);
    }


     public function rejectTrip($id)
    {
        $admin = auth()->user();
        if ($admin->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }
        $trip = Trip::findOrFail($id);
        $trip->approval_status = 'rejected';
        $trip->save();

        return response()->json(['message' => 'trip rejected']);
    }

    public function pendingTrip()
{
    $trips = Trip::where('approval_status', 'pending')->get();

    $tripsWithImages = $trips->map(function ($trip) {
        $images = $trip->getMedia('images')->map(function ($media) {
            return $media->getFullUrl();
        });

        return [
            'id' => $trip->id,
            'name' => $trip->name,
            'location' => $trip->location,
            'price' => $trip->price,
            'capacity' => $trip->capacity,
            'duration' => $trip->duration,
            'trip_type' => $trip->trip_type,
            'approval_status' => $trip->approval_status,
            'partner_id' => $trip->partner_id,
            'description' => $trip->description,
            'images' => $images,
        ];
    });

    return response()->json($tripsWithImages, 200);
}


      public function getPartnerRequests()
{
    $admin = auth()->user();
    if ($admin->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $requests = User::where('is_partner_request', true)
                    ->where('role', 'user')
                    ->get();

    return response()->json($requests);
}


public function adminTripBookings()
{
    $user = auth()->user();

    if ($user->role !== 'admin') {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $bookings = Booking::whereHas('tripBookings')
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

    return response()->json($result, 200);
}


public function PartnerToUser($id)
{
    $admin = auth()->user();
    $user = auth()->user();
    if ($admin->role !== 'admin'&& $user->id !== $id) {
        return response()->json(['message' => 'غير مصرح'], 403);
    }

    $user = User::find($id);

    if (!$user || $user->role !== 'partner')  {
        return response()->json(['message' => 'المستخدم غير موجود أو لبيس شريك'], 400);
    }

    $user->role = 'user';
    $user->is_partner_request = false; 
    $user->save();

    return response()->json(['message' => 'تم تحويل المستخدم إلى مستخدم عادي بنجاح']);

}

}
