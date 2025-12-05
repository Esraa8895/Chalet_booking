<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use App\Models\User;
use App\Notifications\AdminApprovalRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class TripController extends Controller
{

     public function index()
{
    $trip = Trip::where('approval_status', 'approved')->get();

    $trip = $trip->map(function ($trip) {
        $averageRating = $trip->reviews()->avg('rating');


           $images = $trip->getMedia('images')->map(function ($media) {
            return $media->getFullUrl();
        });
        return [
            'id' => $trip->id,
            'name' => $trip->name,
            'location' => $trip->location,
            'price' => $trip->price,
            'capacity' => $trip->capacity,
            'description' => $trip->description,
            'trip_type' => $trip->trip_type,
            'duration' => $trip->duration,
             'start_date' => $trip->start_date,
             'end_date' => $trip->end_date,
             'average_rating' => $averageRating ? round($averageRating, 1) : 0,
            'images' => $images,
        ];
    });

    return response()->json($trip);
}



public function show($id)
{
    $trip = Trip::find($id);

    $averageRating = $trip->reviews()->avg('rating');


    $images = $trip->getMedia('images')->map(function ($media) {
        return $media->getFullUrl();
    });

    return response()->json([
        'id' => $trip->id,
            'name' => $trip->name,
            'location' => $trip->location,
            'price' => $trip->price,
            'capacity' => $trip->capacity,
            'description' => $trip->description,
            'trip_type' => $trip->trip_type,
            'duration' => $trip->duration,
             'start_date' => $trip->start_date,
             'end_date' => $trip->end_date,
             'average_rating' => $averageRating ? round($averageRating, 1) : 0,
            'images' => $images,
    ]);
}

    // إضافة رحلة جديدة
   public function store(Request $request)
{
    $partner = auth()->user();

    if ($partner->role !== 'partner') {
        return response()->json(['message' => 'غير مصرح لك بإضافة رحلة'], 403);
    }

    $validator = Validator::make($request->all(), [
        'name'        => 'required|string|max:255',
        'location'    => 'required|string',
        'price'       => 'required|numeric|min:0',
        'start_date'  => 'required|date|after_or_equal:today',
        'duration'    => 'required|string|max:100', // مثل: "3 أيام"
        'capacity'    => 'required|integer|min:1',
        'description' => 'nullable|string',
        'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
        'trip_type'   => 'required|in:جبلية / طبيعة, بحرية / ثقافية, طبيعية / استكشاف, تخييم / بحرية',
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    $partnerId = auth()->id();

    // تحقق من التكرار
    $exists = Trip::where('name', $request->name)
        ->where('location', $request->location)
        ->where('partner_id', $partnerId)
        ->exists();

    if ($exists) {
        return response()->json(['message' => 'تمت إضافة الرحلة مسبقاً'], 400);
    }

    // حساب end_date من start_date و duration
    $startDate = \Carbon\Carbon::parse($request->start_date);
    $days = (int) filter_var($request->duration, FILTER_SANITIZE_NUMBER_INT);
    $endDate = $startDate->copy()->addDays($days - 1);

    // إنشاء الرحلة
    $trip = Trip::create([
        'name'            => $request->name,
        'location'        => $request->location,
        'capacity'        => $request->capacity,
        'price'           => $request->price,
        'duration'        => $request->duration,
        'start_date'      => $startDate,
        'end_date'        => $endDate, // لازم تكوني ضفتيه في جدول trips
        'trip_type'       => $request->trip_type,
        'approval_status' => 'pending',
        'partner_id'      => $partnerId,
        'description'     => $request->description
    ]);

        $admins = User::where('role', 'admin')->get();
foreach ($admins as $admin) {
    $admin->notify(new AdminApprovalRequest('restaurant', $trip->name, $trip->id));
}


 if ($request->hasFile('images')) {
        foreach ($request->file('images') as $image) {
           $trip->addMedia($image)->toMediaCollection('images', 'public');

        }
    }
          $images = $trip->getMedia('images')->map(function ($media) {
        return $media->getFullUrl();
    });

    return response()->json([
        'message' => 'تم إرسال الرحلة للموافقة',
        'trip'    => $trip,
        'images'  => $images,
    ], 201);
}


    // تعديل بيانات رحلة
    public function update(Request $request, $id)
    {
        $trip = Trip::findOrFail($id);
        if (Auth::id() != $trip->partner_id && Auth::user()->role != 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'name'           => 'sometimes|string|max:255',
            'location'       => 'sometimes|string|max:255',
            'price'          => 'sometimes|numeric|min:0',
            'duration'       => 'sometimes|string|max:100',
            'capacity'       => 'sometimes|integer|min:1',
            'description'    => 'sometimes|string',
            'images.*' =>       'image|mimes:jpeg,png,jpg,gif|max:2048',
            'approval_status'=>'sometimes|in:approved,rejected,pending',
            'trip_type'      =>'sometimes|in:بحرية / ثقافية, طبيعية / استكشاف, تخييم / بحرية'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $trip->update($request->only(['name','location','price','duration','capacity','description','trip_type']));

       if ($request->hasFile('images')) {
        foreach ($request->file('images') as $image) {
            $trip->addMedia($image)->toMediaCollection('images');
        }
    }

    // جلب روابط الصور
    $images = $trip->getMedia('images')->map(function ($media) {
        return $media->getFullUrl();
    });

       return response()->json([
        'message' => 'trip updated and sent for re-approval',
        'trip'  => $trip,
        'images'  => $images
    ]);
    }
    // حذف رحلة
    public function destroy($id)
    {
       $trip = Trip::findOrFail($id);

       if (Auth::id() != $trip->partner_id && Auth::user()->role != 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $trip->delete();
        return response()->json(['message' => 'Trip deleted successfully'], 200);
    }
}


