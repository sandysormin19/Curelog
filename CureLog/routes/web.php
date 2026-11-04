<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AdherenceController;
use App\Http\Controllers\AdviceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CareController;
use App\Http\Controllers\DoseController;
use App\Http\Controllers\MedicationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PremiumController;
use App\Http\Controllers\PriceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProviderController;
use App\Http\Controllers\SeniorController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\FeedbackController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $feedbacks = \App\Models\Feedback::latest()->take(6)->get();

    return view('LandingPage', compact('feedbacks'));
})->name('home');


/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login']);

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register']);

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


/*
|--------------------------------------------------------------------------
| Profile
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'index'])
        ->name('profile');

    Route::put('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::put('/profile/health', [ProfileController::class, 'updateHealth'])
        ->name('profile.health');

    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

});

/*
|--------------------------------------------------------------------------
| Medications
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::resource('medications', MedicationController::class)
        ->except('show')
        ->whereNumber('medication');

    Route::patch('/medications/{medication}/restock', [MedicationController::class, 'restock'])
        ->whereNumber('medication')
        ->name('medications.restock');

    Route::get('/doses/history', [DoseController::class, 'history'])
        ->name('doses.history');

    Route::post('/doses/{schedule}/take', [DoseController::class, 'take'])
        ->whereNumber('schedule')
        ->name('doses.take');

    Route::post('/doses/{schedule}/snooze', [DoseController::class, 'snooze'])
        ->whereNumber('schedule')
        ->name('doses.snooze');

    Route::delete('/doses/{schedule}/take', [DoseController::class, 'undo'])
        ->whereNumber('schedule')
        ->name('doses.undo');

});

/*
|--------------------------------------------------------------------------
| Price Comparison
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/prices', [PriceController::class, 'index'])->name('prices.index');
    Route::get('/prices/{drug}', [PriceController::class, 'show'])
        ->whereNumber('drug')
        ->name('prices.show');

});

/*
|--------------------------------------------------------------------------
| Symptom Advice & Doctors
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/advice', [AdviceController::class, 'index'])->name('advice.index');
    Route::post('/advice', [AdviceController::class, 'check'])->name('advice.check');

    Route::get('/doctors', [ProviderController::class, 'index'])->name('doctors.index');

});

/*
|--------------------------------------------------------------------------
| Premium
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/premium', [PremiumController::class, 'index'])->name('premium.index');
    Route::post('/premium', [PremiumController::class, 'subscribe'])->name('premium.subscribe');
    Route::delete('/premium', [PremiumController::class, 'end'])->name('premium.end');

});

/*
|--------------------------------------------------------------------------
| Complaints & Suggestions
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])
        ->whereNumber('ticket')
        ->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply'])
        ->whereNumber('ticket')
        ->middleware('throttle:10,1')
        ->name('tickets.reply');

});

/*
|--------------------------------------------------------------------------
| Admin / Pharmacist
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::redirect('/', '/admin/prices')->name('home');

    Route::resource('drugs', Admin\DrugController::class)->except('show');
    Route::resource('pharmacies', Admin\PharmacyController::class)->except('show');
    Route::resource('prices', Admin\PriceController::class)->except('show');

    Route::post('/prices/{price}/validate', [Admin\PriceController::class, 'validatePrice'])
        ->name('prices.validate');

    Route::resource('symptoms', Admin\SymptomController::class)->except('show');
    Route::post('/symptoms/{symptom}/validate', [Admin\SymptomController::class, 'validateSymptom'])
        ->name('symptoms.validate');

    Route::resource('providers', Admin\ProviderController::class)
        ->except('show')
        ->parameters(['providers' => 'provider']);
    Route::post('/providers/{provider}/validate', [Admin\ProviderController::class, 'validateProvider'])
        ->name('providers.validate');

    Route::get('/tickets', [Admin\TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [Admin\TicketController::class, 'show'])->name('tickets.show');
    Route::put('/tickets/{ticket}/reply', [Admin\TicketController::class, 'reply'])->name('tickets.reply');
    Route::post('/tickets/{ticket}/close', [Admin\TicketController::class, 'close'])->name('tickets.close');

    Route::get('/premium', [Admin\PremiumController::class, 'index'])->name('premium.index');

    Route::get('/feedback', [Admin\FeedbackController::class, 'index'])->name('feedback.index');
    Route::delete('/feedback/{feedback}', [Admin\FeedbackController::class, 'destroy'])->name('feedback.destroy');

});

/*
|--------------------------------------------------------------------------
| Adherence
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/adherence', [AdherenceController::class, 'index'])
        ->name('adherence.index');

    Route::get('/care/patients/{patient}/adherence', [AdherenceController::class, 'patient'])
        ->whereNumber('patient')
        ->name('care.adherence');

});

/*
|--------------------------------------------------------------------------
| Notifications
|--------------------------------------------------------------------------
*/

Route::get('/notifications', [NotificationController::class, 'index'])
    ->middleware('auth')
    ->name('notifications.index');

/*
|--------------------------------------------------------------------------
| Family Care
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->prefix('care')->name('care.')->group(function () {

    Route::get('/', [CareController::class, 'index'])->name('index');

    Route::post('/invite', [CareController::class, 'createInvite'])->name('invite.store');
    Route::delete('/invite', [CareController::class, 'destroyInvite'])->name('invite.destroy');

    // Dibatasi agar kode undangan tidak bisa ditebak dengan mencoba berulang kali.
    Route::post('/redeem', [CareController::class, 'redeem'])
        ->middleware('throttle:10,1')
        ->name('redeem');

    Route::post('/exit', [CareController::class, 'exit'])->name('exit');

    Route::whereNumber(['patient', 'caregiver'])->group(function () {
        Route::post('/patients/{patient}/manage', [CareController::class, 'manage'])->name('manage');
        Route::get('/patients/{patient}/health', [CareController::class, 'editHealth'])->name('health.edit');
        Route::put('/patients/{patient}/health', [CareController::class, 'updateHealth'])->name('health.update');
        Route::delete('/patients/{patient}', [CareController::class, 'removePatient'])->name('patients.destroy');
        Route::delete('/caregivers/{caregiver}', [CareController::class, 'removeCaregiver'])->name('caregivers.destroy');
    });

});

/*
|--------------------------------------------------------------------------
| Feedback
|--------------------------------------------------------------------------
*/

Route::post('/feedback', [FeedbackController::class, 'store'])
    ->name('feedback.store');

/*
|--------------------------------------------------------------------------
| Customize Features
|--------------------------------------------------------------------------
*/

Route::get('/customize-features', [SettingsController::class, 'edit'])
    ->name('customize.features');

Route::put('/customize-features', [SettingsController::class, 'update'])
    ->middleware('auth')
    ->name('customize.features.update');

/*
|--------------------------------------------------------------------------
| Senior Mode
|--------------------------------------------------------------------------
|
| Dibuka dari tautan pengingat tanpa login, jadi aksesnya dijaga tanda tangan URL.
|
*/

Route::get('/senior', [SeniorController::class, 'open'])
    ->middleware('auth')
    ->name('senior.open');

Route::middleware('signed:relative')->group(function () {

    Route::get('/senior/{user}', [SeniorController::class, 'show'])
        ->whereNumber('user')
        ->name('senior.show');

    Route::post('/senior/{user}/take/{schedule}', [SeniorController::class, 'take'])
        ->whereNumber(['user', 'schedule'])
        ->name('senior.take');

    Route::post('/senior/{user}/snooze/{schedule}', [SeniorController::class, 'snooze'])
        ->whereNumber(['user', 'schedule'])
        ->name('senior.snooze');

});

/*
|--------------------------------------------------------------------------
| Orders
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])
        ->whereNumber('order')
        ->name('orders.cancel');

});

/*
|--------------------------------------------------------------------------
| Partners
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'partner'])->prefix('partner')->name('partner.')->group(function () {

    Route::get('/', [PartnerController::class, 'index'])->name('index');
    Route::put('/prices', [PartnerController::class, 'savePrice'])->name('prices');
    Route::post('/orders/{order}/complete', [PartnerController::class, 'completeOrder'])
        ->whereNumber('order')
        ->name('orders.complete');
    Route::put('/listing', [PartnerController::class, 'updateListing'])->name('listing');
    Route::post('/listing/sponsor', [PartnerController::class, 'sponsor'])->name('sponsor');

});
