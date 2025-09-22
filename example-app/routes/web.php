<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\ScheduledMailController;
use App\Http\Controllers\MailHistoryController;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Tu môžeš definovať routy priamo prístupné z prehliadača.
| Každá routa je priradená k metóde v kontroléri.
|
*/

// Root presmerovanie na index kontaktov
Route::get('login',    [\App\Http\Controllers\AuthController::class, 'showLogin'])->name('login');
Route::post('login',   [\App\Http\Controllers\AuthController::class, 'login']);
Route::get('register', [\App\Http\Controllers\AuthController::class, 'showRegister'])->name('register');
Route::post('register',[\App\Http\Controllers\AuthController::class, 'register']);
Route::post('logout',  [\App\Http\Controllers\AuthController::class, 'logout'])->name('logout');
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('contacts.index');
    }
    return redirect()->route('login');
});

// CRUD pre kontakty
Route::resource('contacts', ContactController::class);

// CRUD pre šablóny mailov
Route::resource('templates', TemplateController::class);

// CRUD pre plánované maily
Route::resource('scheduled-mails', ScheduledMailController::class);
Route::get(
    'scheduled-mails/{scheduledMail}/copy',
    [ScheduledMailController::class, 'copy']
)->name('scheduled-mails.copy');
// Manuálne spustenie odoslania naplánovaných mailov

Route::get('scheduled-mails/{scheduledMail}/send',
    [ScheduledMailController::class, 'send']
)->name('scheduled-mails.send')
    ->middleware('auth');
// teraz to bude volať existujúcu metódu sendReport()
Route::get('templates/{template}/copy', [TemplateController::class, 'copy'])
    ->name('templates.copy');
// Zobrazenie histórie odoslaných mailov (index, show)
Route::resource('mail-histories', MailHistoryController::class)
    ->only(['index', 'show']);
// Premapovanie histórie na nový plán (copy)
Route::get(
    'mail-histories/{history}/copy',
    [MailHistoryController::class, 'copy']
)->name('mail-histories.copy');
Route::resource('mail-histories', MailHistoryController::class)
    ->only(['index','show']);
Route::get('/google/redirect', function () {
    return Socialite::driver('google')
        ->scopes(['https://mail.google.com/'])
        ->with([
            'access_type' => 'offline',
            'prompt'      => 'consent',
        ])
        ->redirect();
});
Route::get('/google/callback', function () {
    $googleUser = Socialite::driver('google')->stateless()->user();
    /** @var \App\Models\User $user **/
    $user = auth()->user();

    // Ulož ako JSON do gmail_token
    $payload = [
        'access_token'  => $googleUser->token,
        'refresh_token' => $googleUser->refreshToken,
        'expires_in'    => $googleUser->expiresIn,
        'created'       => now()->timestamp,
    ];
    $user->update([
        'gmail_token' => json_encode($payload),
    ]);

    return redirect()->route('scheduled-mails.index')
        ->with('success', 'Gmail pripojený.');
});
Route::get(
    'mail-histories/{history}/copy',
    [MailHistoryController::class, 'copy']
)->name('mail-histories.copy');
Route::middleware('auth')->group(function(){
    // history list & detail
    Route::resource('mail-histories', MailHistoryController::class)
        ->only(['index','show']);

    // copy from history
    Route::get(
        'mail-histories/{history}/copy',
        [MailHistoryController::class,'copy']
    )->name('mail-histories.copy');
});

