<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Models\User;
use App\Notifications\AdminApprovalRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class RestaurantController extends Controller
{

 public function index()
    {

        $restaurants = Restaurant::where('approval_status', 'approved')->get();

    $restaurants = $restaurants->map(function ($restaurants) {
        $averageRating = $restaurants->reviews()->avg('rating');


           $images = $restaurants->getMedia('images')->map(function ($media) {
            return $media->getFullUrl();
        });

    return [
        'id' => $restaurants->id,
        'name' => $restaurants->name,
        'location' => $restaurants->location,
        'cuisine_type' => $restaurants->cuisine_type,
        'capacity' => $restaurants->capacity,
        'opening_time' => $restaurants->opening_time,
        'closing_time' => $restaurants->closing_time,
        'average_rating' => $averageRating ? round($averageRating, 1) : 0,
        'contact_number' => $restaurants->contact_number,
        'images' => $images
    ];
});


        return response()->json($restaurants);
    }


    // جلب مطعم واحد عبر الـ ID
    public function show($id)
    {
        $restaurant = Restaurant::find($id);
         $averageRating = $restaurant->reviews()->avg('rating');


    $images = $restaurant->getMedia('images')->map(function ($media) {
        return $media->getFullUrl();
    });

    return response()->json([
            'id' => $restaurant->id,
            'name' => $restaurant->name,
            'location' => $restaurant->location,
            'cuisine_type' => $restaurant->cuisine_type,
            'capacity' => $restaurant->capacity,
            'opening_time' => $restaurant->opening_time,
            'closing_time' => $restaurant->closing_time,
            'average_rating' => $averageRating ? round($averageRating, 1) : 0,
            'contact_number' => $restaurant->contact_number,
            'images' => $images,
    ]);
    }

       // إنشاء مطعم مع رفع الصور
    public function store(Request $request)
    {
        $partner = auth()->user();
        if ($partner->role !== 'partner') {
            return response()->json(['message' => 'غير مصرح لك بإضافة مطعم'], 403);
        }

        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'location'       => 'required|string|max:255',
            'cuisine_type'   => 'required|string|max:100',
            'opening_time'   => 'required|date_format:H:i',
            'closing_time'   => 'required|date_format:H:i|after:opening_time',
            'contact_number' => 'required|string|max:20',
            'capacity'       => 'required|integer',
            'images.*'       => 'image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // تحقق من التكرار
        $exists = Restaurant::where('name', $request->name)
            ->where('location', $request->location)
            ->where('partner_id', $partner->id)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'تمت إضافة المطعم مسبقاً'], 400);
        }

        $restaurant = Restaurant::create([
            'name' => $request->name,
            'location' => $request->location,
            'capacity' => $request->capacity,
            'contact_number' => $request->contact_number,
            'opening_time' => $request->opening_time,
            'closing_time' => $request->closing_time,
            'cuisine_type' => $request->cuisine_type,
            'approval_status' => 'pending',
            'partner_id' => $partner->id,
        ]);
    $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $admin->notify(new AdminApprovalRequest('restaurant', $restaurant->name, $restaurant->id));
        }

        // رفع الصور إن وُجدت
 if ($request->hasFile('images')) {
        foreach ($request->file('images') as $image) {
           $restaurant->addMedia($image)->toMediaCollection('images', 'public');

        }
    }


        //  روابط الصور
          $images = $restaurant->getMedia('images')->map(function ($media) {
        return $media->getFullUrl(); // يضمن الوصول عبر URL
    });

        // إشعار الأدمن

        return response()->json([
            'message' => 'تم إرسال المطعم للموافقة',
            'restaurant' => $restaurant,
            'images' => $images,
        ], 201);
    }



    // تحديث بيانات مطعم
    public function update(Request $request, $id)
    {
        $restaurant = Restaurant::findOrFail($id);
       if (Auth::id() != $restaurant->partner_id && Auth::user()->role != 'admin')
 {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'name'           => 'sometimes|string|max:255',
            'location'       => 'sometimes|string|max:255',
            'cuisine_type'   => 'sometimes|string|max:100',
            'opening_time' => 'sometimes|date_format:H:i',
            'closing_time' => 'sometimes|date_format:H:i|after:opening_time',
            'images.*' =>  'image|mimes:jpeg,png,jpg,gif|max:2048', // تحقق من الصور
            'capacity'       => 'sometimes|integer',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

      $restaurant->update($request->only(['name','location','cuisine_type','opening_time','closing_time','capacity']));

       if ($request->hasFile('images')) {
        foreach ($request->file('images') as $image) {
            $restaurant->addMedia($image)->toMediaCollection('images');
        }
    }

    // جلب روابط الصور
    $images = $restaurant->getMedia('images')->map(function ($media) {
        return $media->getFullUrl();
    });

       return response()->json([
        'message' => 'restaurant updated and sent for re-approval',
        'restaurant'  => $restaurant,
        'images'  => $images
    ]);
    }

    // حذف مطعم
    public function destroy($id)
    {
        $restaurant = Restaurant::find($id);
        if (!$restaurant) {
            return response()->json(['error' => 'Restaurant not found'], 404);
        }

        $restaurant->delete();
        return response()->json(['message' => 'Restaurant deleted successfully'], 200);
    }
}


