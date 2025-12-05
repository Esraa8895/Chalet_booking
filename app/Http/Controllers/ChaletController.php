<?php

namespace App\Http\Controllers;
use App\Models\User;
use App\Models\Chalet;
use App\Notifications\ChaletSubmitted;
use App\Services\GeolocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Models\Cluster;
use App\Notifications\AdminApprovalRequest;
use Illuminate\Support\Facades\Log;

class ChaletController extends Controller
{

   public function index()
{
    $chalets = Chalet::where('approval_status', 'approved')->get();

    $chalets = $chalets->map(function ($chalet) {
        $averageRating = $chalet->reviews()->avg('rating');


           $images = $chalet->getMedia('images')->map(function ($media) {
            return $media->getFullUrl();
        });
        return [
            'id' => $chalet->id,
            'name' => $chalet->name,
            'location' => $chalet->location,
            'price_per_night' => $chalet->price_per_night,
            'capacity' => $chalet->capacity,
            'description' => $chalet->description,
            'features' => $chalet->features->pluck('name'),
            'average_rating' => $averageRating ? round($averageRating, 1) : 0,
            'images' => $images,
        ];
    });

    return response()->json($chalets);
}


public function show($id)
{
    $chalet = Chalet::with('features')->findOrFail($id);

    $averageRating = $chalet->reviews()->avg('rating');

    // جلب روابط الصور
    $images = $chalet->getMedia('images')->map(function ($media) {
        return $media->getFullUrl();
    });

    return response()->json([
        'id' => $chalet->id,
        'name' => $chalet->name,
        'location' => $chalet->location,
        'price_per_night' => $chalet->price_per_night,
        'capacity' => $chalet->capacity,
        'description' => $chalet->description,
        'features' => $chalet->features->pluck('name'),
        'average_rating' => $averageRating ? round($averageRating, 1) : 0,
        'images' => $images,
    ]);
}




    public function store(Request $request)
    {

    $owner = auth()->user();
    if ($owner->role !== 'chalet_owner') {
        return response()->json(['message' => 'غير مصرح لك بإضافة شاليه'], 403);
    }
        $request->validate([
            'name' => 'required|string',
            'location' => 'required|string',
            'price_per_night' => 'required|numeric',
            'capacity' => 'required|integer',
            'description' => 'nullable|string',
        ]);

        $ownerId = Auth::id();

        //  التحقق من التكرار
        $exists = Chalet::where('name', $request->name)
            ->where('location', $request->location)
            ->where('owner_id', $ownerId)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'تمت إضافة الشاليه مسبقاً'
            ], 400);
        }
$coordinates = GeolocationService::getCoordinatesFromLocation($request->location);

if (!$coordinates || !isset($coordinates['latitude'], $coordinates['longitude'])) {
    return response()->json(['message' => 'لم يتم العثور على الإحداثيات لهذا الموقع'], 400);
}


// بعد حفظ الشاليه ورفع الصور
$chalet = Chalet::create([
    'name' => $request->name,
    'location' => $request->location,
    'price_per_night' => $request->price_per_night,
    'latitude' => $coordinates['latitude'],
    'longitude' => $coordinates['longitude'],
    'capacity' => $request->capacity,
    'description' => $request->description,
    'approval_status' => 'pending',
    'owner_id' => $ownerId
]);

// إرسال إشعار للأدمن
$admins = User::where('role', 'admin')->get();
foreach ($admins as $admin) {
    $admin->notify(new AdminApprovalRequest('chalet', $chalet->name, $chalet->id));
}


        //  رفع الصورة إن وُجدت
      if ($request->hasFile('images')) {
        foreach ($request->file('images') as $image) {
           $chalet->addMedia($image)->toMediaCollection('images', 'public');

        }
    }


        //  روابط الصور
          $images = $chalet->getMedia('images')->map(function ($media) {
        return $media->getFullUrl(); // يضمن الوصول عبر URL
    });

return response()->json([
    'message' => 'تم إرسال الشاليه للموافقة',
    'chalet' => $chalet,
    'images' => $images,
    'coordinates' => $coordinates
], 201);
}


public function update(Request $request, $id)
{
    $chalet = Chalet::findOrFail($id);

    if (Auth::id() != $chalet->owner_id && Auth::user()->role != 'admin') {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    $validator = Validator::make($request->all(), [
        'name' => 'sometimes|required|string',
        'location' => 'sometimes|required|string',
        'price_per_night' => 'sometimes|required|numeric',
        'capacity' => 'sometimes|required|integer',
        'description' => 'sometimes|string',
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    // تحديث الحقول المطلوبة فقط
    $updatedFields = $request->only(['name','location','price_per_night','capacity','description']);
    $chalet->update($updatedFields);

    // معالجة الصور
    $images = [];
    if ($request->hasFile('images')) {
        foreach ($request->file('images') as $image) {
            $chalet->addMedia($image)->toMediaCollection('images');
        }
    }

    // جلب روابط الصور الحالية
    if ($request->hasFile('images')) {
        $images = $chalet->getMedia('images')->map(fn($media) => $media->getFullUrl());
    }

    return response()->json([
        'message' => 'chalet updated and sent for re-approval',
        'updated_fields' => $updatedFields,
        'images' => $images
    ]);
}




    public function destroy($id)
    {
        $chalet = Chalet::findOrFail($id);

        if (Auth::id() != $chalet->owner_id && Auth::user()->role != 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }


        $chalet->delete();
        return response()->json(['message' => 'Chalet deleted']);
    }
}
