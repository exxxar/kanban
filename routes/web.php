<?php

use App\Http\Controllers\ManifestController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BoardAccessController;
use App\Models\ApiToken;
use App\Models\Board;
use App\Services\TaskApiTester;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application.
|
*/

Route::post('/board/join', [BoardController::class, 'join'])
    ->name('board.join');

// Закрепление доски доступно без предварительной авторизации.
// Защита: CSRF, ограничение частоты запросов и проверка владельца в транзакции.
Route::post('/board/{uuid}/claim', [BoardAccessController::class, 'claim'])
    ->middleware('throttle:10,1')
    ->name('board.claim');

Route::get('/board/{uuid}', [BoardController::class, 'show'])
    ->middleware('board.access')
    ->name('board.show');

// Управление доступом доски использует браузерную сессию Laravel.
// URL оставлены прежними (/api/boards/...), чтобы не менять frontend.
Route::prefix('api/boards')->middleware('board.access')->group(function () {
    Route::get('{uuid}/access', [BoardAccessController::class, 'show']);
    Route::put('{uuid}/access', [BoardAccessController::class, 'updateAccess']);
    Route::post('{uuid}/access/members', [BoardAccessController::class, 'invite']);
    Route::post('{uuid}/access/members/bulk', [BoardAccessController::class, 'inviteBatch']);
    Route::patch('{uuid}/access/members/{userId}', [BoardAccessController::class, 'updateMember']);
    Route::delete('{uuid}/access/members/{userId}', [BoardAccessController::class, 'removeMember']);
    Route::get('{uuid}/access/roles', [BoardAccessController::class, 'roles']);
});

Route::get('/sw.js', function () {
    $path = public_path('sw.js');

    if (!file_exists($path)) {
        abort(404);
    }

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'application/javascript',
        'Service-Worker-Allowed' => '/board/',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
});

Route::get('/manifest.json', [ManifestController::class, 'show']);

Route::get('/', [HomeController::class, 'index']);

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

use App\Mail\TaskCreatedMail;
use App\Models\Task;
use Illuminate\Support\Facades\Mail;

Route::get('/test-mail', function () {
    $task = new Task([
        'title' => 'Тестовая задача через маршрут',
        'description' => 'Это описание тестовой задачи для проверки HTML-шаблона письма.',
        'priority' => 'medium'
    ]);

    $recipient = config('mail.from.address') ?? 'test@example.com';

    try {
        Mail::to($recipient)->send(new TaskCreatedMail($task));
        return "Письмо успешно отправлено на $recipient! Проверьте Mailpit или вашу почту.";
    } catch (\Exception $e) {
        return "Ошибка при отправке: " . $e->getMessage();
    }
});

require __DIR__.'/auth.php';
