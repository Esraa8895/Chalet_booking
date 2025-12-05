<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller

{

    public function store(Request $request)
{
    $request->validate([
        'rating' => 'required|integer|between:1,5',
        'comment' => 'nullable|string',
        'reviewable_id' => 'required|integer',
        'reviewable_type' => 'required|string',
    ]);


    $existingReview = Review::where('user_id', auth()->id())
        ->where('reviewable_id', $request->reviewable_id)
        ->where('reviewable_type', $request->reviewable_type)
        ->first();

    if ($existingReview) {
        return response()->json([
            'message' => 'لقد قمت بتقييم هذا العنصر مسبقاً',
        ], 400);
    }

    $review = Review::create([
        'user_id' => auth()->id(),
        'rating' => $request->rating,
        'comment' => $request->comment,
        'reviewable_id' => $request->reviewable_id,
        'reviewable_type' => $request->reviewable_type,
    ]);

    return response()->json([
        'message' => 'تم إضافة التقييم بنجاح',
        'review' => $review,
    ], 201);
}



    public function getReviews($type, $id)
    {
        $model = "App\\Models\\" . ucfirst($type);

        if (!class_exists($model)) {
            return response()->json(['message' => 'النوع غير معروف'], 400);
        }

        $item = $model::find($id);

        if (!$item) {
            return response()->json(['message' => 'العنصر غير موجود'], 404);
        }

        return response()->json($item->reviews);
    }


        public function destroy($id)
    {
        $review = Review::find($id);

        if (!$review) {
            return response()->json(['message' => 'التقييم غير موجود'], 404);
        }

        if (Auth::id() !== $review->user_id) {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $review->delete();

    }

}
