<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChaletController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ChaletBookingController;
use App\Http\Controllers\ClusterController;
use App\Http\Controllers\ClusteringController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RestaurantBookingController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TripBookController;
use App\Http\Controllers\TripController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::controller(AuthController::class)->group(function () {
    Route::post('/register', 'register');
    Route::post('/login', 'login');
});


Route::middleware('auth:api')->group(function () {
        Route::get('/logout', [AuthController::class, 'logout']);

    Route::middleware('auth:api')->controller(UserController::class)->group(function () {
        Route::get('/users', 'GetUsers');
        // Route::get('/user/{id}', 'getUser');
        Route::get('/user/profile','profile');
        Route::get('/user/bookings','myBookings');
        Route::post('/user/edit', 'updateProfile');
        Route::post('/user/search', 'search');
        Route::get('/editors', 'AllEditors');
        Route::put('/editor/edit/{id}', 'updateEditor');
        Route::post('/editor/add', 'addEditor');
        Route::delete('/editor/delete/{id}', 'deleteEditor');
        Route::post('/request-chalet-owner','requestChaletOwner');
        Route::post('/request-partner','requestPartner');
    });


// لملاك الشاليهات (auth)
    Route::middleware(['auth:api'])->controller(ChaletController::class)->group(function () {
        Route::post('/chalet/add', 'store');
        Route::put('/chalet/update/{id}', 'update');
        Route::delete('/chalet/delete/{id}', 'destroy');
        Route::get('/chalet/{id}', 'show');

    });

    Route::middleware(['auth:api'])->controller(ChaletBookingController::class)->group(function(){
        Route::post('/chaletBooking/add','store');
        Route::get('/chaletBooking/{id}/shares', 'adminOwnerShare');
        Route::get('/owner_bookings', 'ownerBookings');
        Route::put('/chaletBooking/{id}/cancel', 'cancel');
    });
// للأدمن فقط
Route::middleware(['auth:api'])->prefix('admin')->controller(AdminController::class)->group(function () {
    Route::get('/chalets/pending','pendingChalets');
    Route::post('/chalets/{id}/approve', 'approveChalet');
    Route::post('/chalets/{id}/reject','rejectChalet');
    Route::get('/chalet-owner-requests', 'getOwnerRequests');
    Route::post('/approve-owner/{id}', 'approveChaletOwner');
    Route::post('/reject-owner/{id}', 'rejectChaletOwner');
    Route::delete('/delete-owner/{id}','downgradeToUser');
    Route::delete('/delete-partner/{id}','PartnerToUser');
    Route::get('/notifications','notifications');
    Route::post('/approve-partner/{id}/approve', 'approvePartner');
    Route::post('/reject-partner/{id}/reject','rejectPartner');
    Route::get('/restaurant/pending','pendingRestaurants');
    Route::post('/restaurant/{id}/approve', 'approveRestaurant');
    Route::post('/restaurant/{id}/reject','rejectRestaurant');
    Route::get('/trip/pending','pendingTrip');
    Route::post('/trip/{id}/approve', 'approveTrip');
    Route::post('/trip/{id}/reject','rejectTrip');
    Route::get('/partner-requests', 'getPartnerRequests');
    Route::get('/tripBookings','adminTripBookings');
});

});



Route::middleware(['auth:api'])->controller(PaymentController::class)->group(function () {
Route::get('/booking/{id}/payment-status','getPaymentStatus');
Route::get('/booking/{id}/reminder','checkRemainingPaymentAndNotify');
Route::post('/payment/add','pay');
Route::get('/payment/{id}','bookingPayments');
Route::get('/payments','index');
});


Route::middleware(['auth:api'])->controller(BookingController::class)->group(function () {
    Route::get('bookings','index');
    Route::get('booking/{id}', 'show');
    Route::put('booking/edit/{id}', 'update');
    Route::delete('booking/delete/{id}', 'destroy');
    Route::get('/countBookings', 'countBookings');
    Route::get('/restaurantBooking/{id}/shares', 'calculateRestaurantShares');
});


Route::middleware(['auth:api'])->controller(RestaurantBookingController::class)->group(function () {
    Route::post('/restaurant_booking/add','store');
    Route::get('/partner_bookings', 'partnerBookings');
    Route::post('/approve_booking', 'updateStatus');
    Route::put('/restaurantBook/{id}/cancel','cancel');

});
Route::middleware(['auth:api'])->controller(RestaurantController::class)->group(function () {
    Route::post('/restaurant/add','store');
    Route::get('restaurant/{id}', 'show');
    Route::put('restaurant/edit/{id}', 'update');
    Route::delete('restaurant/delete/{id}', 'destroy');

});

Route::middleware(['auth:api'])->controller(TripController::class)->group(function () {
    Route::post('/trip/add','store');
    Route::get('trips','index');
    Route::get('trip/{id}', 'show' );
    Route::put('trip/edit/{id}', 'update');
    Route::delete('trip/delete/{id}', 'destroy');

});


Route::middleware(['auth:api'])->controller(TripBookController::class)->group(function () {
    Route::post('/tripBook/add','store');
    Route::put('/tripBook/{id}/cancel','cancel');
    Route::get('/partnerTripBook','partnerBookings');

});

Route::middleware(['auth:api'])->controller(ClusteringController::class)->group(function (){
Route::get('/cluster/run', 'runClustering');
Route::get('clusters', 'updateClustersFromUsers');
Route::get('/recommend/{userId}','recommendForUser');
Route::get('/update-clusters', 'getClusters');
Route::get('/update-centers', 'getCentersClusters');

});

Route::middleware(['auth:api'])->controller(FeatureController::class)->group(function (){
Route::get('/features', 'getApprovedFeatures');
Route::post('/features/request','requestFeature');
Route::post('/chalets/{chalet}/features', 'attachFeatureToChalet');
Route::post('/feature/{id}/approve', 'approveFeature');
});


Route::middleware(['auth:api'])->controller(ReviewController::class)->group(function () {
Route::post('review/add','store');
Route::get('/reviews/{type}/{id}','getReviews');
});


Route::middleware(['auth:api'])->controller(NotificationController::class)->group(function () {
    Route::get('/notifications','showNotifications');
    Route::post('/notifications/{id}/read','markAsRead');
});

Route::get('/chalets',[ChaletController::class,'index'] );
Route::get('/restaurants',[RestaurantController::class,'index']);
Route::get('/trips',[TripController::class,'index']);
