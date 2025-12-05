<?php

namespace App\Http\Controllers;

use App\Models\Chalet;
use App\Models\Feature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeatureController extends Controller
{
    
  public function getApprovedFeatures()
    {
        $features = Feature::get();
        return response()->json($features);
    }


        public function requestFeature(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:features,name',
        ]);

        $feature = Feature::create([
            'name' => $request->name,
            'is_approved' => false, // تنتظر موافقة الأدمن
        ]);

        return response()->json([
            'message' => 'تم إرسال طلب الميزة بانتظار موافقة الأدمن',
            'feature' => $feature
        ], 201);
    }


     public function approveFeature($id)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $feature = Feature::findOrFail($id);
        $feature->is_approved = true;
        $feature->save();

        return response()->json(['message' => 'تمت الموافقة على الميزة']);
    }//ربط الميزة مع الشاليه
     public function attachFeatureToChalet(Request $request, $chaletId)
    {
        $request->validate([
            'feature_ids' => 'required|array',
            'feature_ids.*' => 'exists:features,id'
        ]);

        $chalet = Chalet::findOrFail($chaletId);


        if ($chalet->owner_id !== Auth::id()) {
            return response()->json(['message' => 'غير مصرح لك'], 403);
        }

        // ربط الميزات بالشاليه
        $chalet->features()->syncWithoutDetaching($request->feature_ids);

        return response()->json(['message' => 'تم ربط الميزات بالشاليه بنجاح']);
    }
}
