<?php

namespace App\Http\Controllers;

use App\Models\Chalet;
use App\Models\Cluster;
use App\Models\Feature;
use App\Models\Restaurant;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Support\Facades\DB;

class ClusteringController extends Controller
{

public function getClusters()
{
    $filePath = base_path('python/users_clusters_result.json');

    if (!file_exists($filePath)) {
        return response()->json(['error' => 'File not found'], 404);
    }

    $data = json_decode(file_get_contents($filePath), true);

    if (!$data || !is_array($data)) {
        return response()->json(['error' => 'Invalid JSON format'], 400);
    }

    foreach ($data as $entry) {
        $userId = $entry['user_id'];
        $clusterId = $entry['cluster'];

        // تجاهل أي foreign key error باستخدام try-catch
        try {
            DB::table('users')
                ->where('id', $userId)
                ->update(['cluster_id' => $clusterId]);
        } catch (\Exception $e) {

            continue;
        }
    }

    $allUsers = DB::table('users')
        ->select('id','cluster_id')
        ->get();

    return response()->json([
        'message' => 'تم تحديث المستخدمين بالكلاستر',
        'users'   => $allUsers
    ]);
}


//الكود الي بيرجع كل مستخدم مع مميزاته وبيحول ل 0و1
public function updateClustersFromUsers()
{
    $allFeatures = Feature::pluck('name')->toArray();
    $allTripTypes = ['جبلية / طبيعة', 'بحرية / ثقافية', 'طبيعية / استكشاف', 'تخييم / بحرية'];
    $allCuisines = ['مشاوي كبب', 'غربي', 'وجبات سريعة', 'بحري'];

    $users = User::with(
        'bookings.chaletBookings.chalet.features',
        'bookings.tripBookings.trip',
        'bookings.restaurantBookings.restaurant'
    )->get();

    $allUsers = [];

    foreach ($users as $user) {
        $latitudes = [];
        $longitudes = [];
        $prices = [];

        foreach ($user->bookings as $booking) {
            foreach ($booking->chaletBookings as $cb) {
                if ($cb->chalet) {
                    $latitudes[] = (float) $cb->chalet->latitude;
                    $longitudes[] = (float) $cb->chalet->longitude;
                    $prices[] = (float) ($cb->chalet->price_per_night ?? 0);
                }
            }
        }

        $lat = count($latitudes) ? array_sum($latitudes) / count($latitudes) : 0;
        $lon = count($longitudes) ? array_sum($longitudes) / count($longitudes) : 0;
        $price = count($prices) ? array_sum($prices) / count($prices) : 0;

        // ميزات الشاليه كـ 0/1
        $chaletFeatures = array_fill(0, count($allFeatures), 0);
        foreach ($user->bookings as $booking) {
            foreach ($booking->chaletBookings as $cb) {
                if ($cb->chalet) {
                    $names = $cb->chalet->features->pluck('name')->toArray();
                    foreach ($allFeatures as $i => $f) {
                        if (in_array($f, $names)) $chaletFeatures[$i] = 1;
                    }
                }
            }
        }

        // المطابخ كـ 0/1
        $cuisineType = array_fill(0, count($allCuisines), 0);
        foreach ($user->bookings as $booking) {
            foreach ($booking->restaurantBookings as $rb) {
                if ($rb->restaurant) {
                    foreach ($allCuisines as $i => $c) {
                        if (trim($rb->restaurant->cuisine_type) === $c) $cuisineType[$i] = 1;
                    }
                }
            }
        }

        // الرحلات كـ 0/1
        $trips = array_fill(0, count($allTripTypes), 0);
        foreach ($user->bookings as $booking) {
            foreach ($booking->tripBookings as $tb) {
                if ($tb->trip) {
                    foreach ($allTripTypes as $i => $t) {
                        if (trim($tb->trip->trip_type) === $t) $trips[$i] = 1;
                    }
                }
            }
        }

        // البيانات النهائية: كلها أرقام
        $userData = [
            'id' => $user->id,
            'latitude' => $lat,
            'longitude' => $lon,
            'average_price' => $price,
            'chalet_features' => $chaletFeatures,
            'cuisine_type' => $cuisineType,
            'trips' => $trips
        ];

        $allUsers[] = $userData;
    }

    // طباعة JSON مرتب
    echo json_encode($allUsers, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    // حفظ الملف للـ KMeans
    file_put_contents(
        base_path('python/users_features.json'),
        json_encode($allUsers, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );

    return response()->json([
        'message' => 'User data exported for clustering',
        'users_count' => count($allUsers)
    ]);
}






public function runClustering()
{
    // جلب بيانات المستخدمين
    $usersData = $this->updateClustersFromUsers();

    //  سجل البيانات قبل الإرسال للبايثون
    Log::info('Users data sent to Python KMeans:', $usersData);

    //  تحويل البيانات لـ JSON
    $jsonInput = json_encode($usersData);

    $pythonPath = 'C:\Users\User\AppData\Local\Programs\Python\Python312\python.exe';
    $scriptPath = base_path('python/cluster_users.py');

    if (!file_exists($scriptPath)) {
        Log::error('Python script not found at: ' . $scriptPath);
        return response()->json(['error' => 'Python script not found.'], 500);
    }

    //  تشغيل البايثون مع تمرير البيانات
    $process = new Process([$pythonPath, $scriptPath], base_path());
    $process->setInput($jsonInput);
    $process->run();

    //  التحقق من نجاح العملية
    if (!$process->isSuccessful()) {
        Log::error('Python script error: ' . $process->getErrorOutput());
        return response()->json(['error' => 'Python script failed.'], 500);
    }

    //  قراءة الناتج من البايثون
    $output = $process->getOutput();

    // سجل الناتج قبل التحديث
    Log::info('Clusters result from Python:', ['output' => $output]);

    $clustersResult = json_decode($output, true);

    if (!is_array($clustersResult)) {
        Log::error('Invalid JSON from Python:', ['raw_output' => $output]);
        return response()->json(['error' => 'Invalid JSON from Python.'], 500);
    }

    //  تحديث المستخدمين بالـ cluster_id الجديد
    foreach ($clustersResult as $item) {
        User::where('id', $item['user_id'])->update(['cluster_id' => $item['cluster']]);
    }

    //  سجل بعد التحديث للتأكد
    Log::info('Updated users with new clusters', $clustersResult);

    return response()->json([
        'message' => 'Clustering done and users updated (DEBUG MODE)',
        'clusters' => $clustersResult
    ]);
}




    public function recommendForUser($userId)
    {
        $user = User::with('bookings.chaletBookings', 'bookings.tripBookings', 'bookings.restaurantBookings')->findOrFail($userId);

        $visitedChaletIds = $user->bookings->flatMap->chaletBookings->pluck('chalet_id')->unique();
        $visitedTripIds = $user->bookings->flatMap->tripBookings->pluck('trip_id')->unique();
        $visitedRestaurantIds = $user->bookings->flatMap->restaurantBookings->pluck('restaurant_id')->unique();

        $cluster = Cluster::find($user->cluster_id);

        if (!$cluster) {
            return response()->json(['error' => 'User cluster not found.'], 404);
        }


        $clusterChalets = Chalet::with('features')
            ->whereNotIn('id', $visitedChaletIds)
            ->get();

        $allFeatures = Feature::pluck('name')->toArray();
        $preferredFeatures = [];
        foreach ($cluster->chalet_features ?? [] as $index => $value) {
            if ($value === 1) {
                $preferredFeatures[] = $allFeatures[$index];
            }
        }

        $recommendedChalets = $clusterChalets->map(function ($chalet) use ($preferredFeatures, $cluster) {
            $chaletFeatureNames = $chalet->features->pluck('name')->toArray();
            $matchedFeatures = array_intersect($chaletFeatureNames, $preferredFeatures);
            $matchCount = count($matchedFeatures);


            $priceScore = $cluster->avg_chalet_price > 0
                ? 1 - abs($chalet->price_per_night - $cluster->avg_chalet_price) / $cluster->avg_chalet_price
                : 0;

            $score = $matchCount + $priceScore;
            $chalet->recommendation_score = round($score, 2);

            return $chalet;
        })->sortByDesc('recommendation_score')->values();


        $allCuisines = ['مشاوي كبب', 'غربي', 'وجبات سريعة', 'بحري'];
        $preferredCuisines = [];
        foreach ($cluster->cuisine_type ?? [] as $index => $value) {
            if ($value === 1) {
                $preferredCuisines[] = $allCuisines[$index];
            }
        }

        $recommendedRestaurants = Restaurant::whereNotIn('id', $visitedRestaurantIds)
            ->get()
            ->filter(function ($restaurant) use ($preferredCuisines) {
                return in_array(trim($restaurant->cuisine_type), $preferredCuisines);
            })
            ->values();

        $allTripTypes = ['جبلية / طبيعة', 'بحرية / ثقافية', 'طبيعية / استكشاف', 'تخييم / بحرية'];
        $preferredTrips = [];
        foreach ($cluster->trip_preferences ?? [] as $index => $value) {
            if ($value === 1) {
                $preferredTrips[] = $allTripTypes[$index];
            }
        }

        $recommendedTrips = Trip::whereNotIn('id', $visitedTripIds)
            ->get()
            ->filter(function ($trip) use ($preferredTrips) {
                return in_array(trim($trip->trip_type), $preferredTrips);
            })
            ->values();

        return response()->json([
            'recommended_chalets' => $recommendedChalets,
            'recommended_restaurants' => $recommendedRestaurants,
            'recommended_trips' => $recommendedTrips,
        ]);
    }


public function getCentersClusters()
{

     $filePath = base_path('python/clusters_centers.json');

    if (!file_exists($filePath)) {
        return response()->json(['error' => 'File not found'], 404);
    }

    $data = json_decode(file_get_contents($filePath), true);

foreach ($data as $entry) {
    if (!isset($entry['cluster']) || !isset($entry['center']) || !is_array($entry['center'])) {
        continue;
    }

    $clusterId = $entry['cluster'];
    $center = $entry['center'];

    try {
        DB::table('clusters')->updateOrInsert(
            ['id' => $clusterId],
            [
                'latitude' => $center[0] ?? null,
                'longitude' => $center[1] ?? null,
                'avg_chalet_price' => $center[2] ?? null,
                'chalet_features' => json_encode(array_slice($center, 3, 10)), // مصفوفة JSON
                'trip_preferences' => json_encode(array_slice($center, 13, 4)), // مصفوفة JSON
                'cuisine_type' => json_encode(array_slice($center, 17, 4)), // مصفوفة JSON
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    } catch (\Exception $e) {
        continue;
    }
}

}
}
