
<?php

use App\Http\Controllers\AI\AIClientController;
use App\Http\Controllers\Api\BoardClientFinanceController;
use App\Http\Controllers\Api\BoardClientsController;
use App\Http\Controllers\Api\BoardNoteController;
use App\Http\Controllers\Api\ClientFinanceController;
use App\Http\Controllers\Api\ClientFinancialStatsController;
use App\Http\Controllers\Api\ClientReminderController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BoardAccessController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ColumnController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KanbanController;
use App\Http\Controllers\OnlineController;
use App\Http\Controllers\PushController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TaskAttachmentController;
use App\Http\Controllers\TaskCommentController;
use App\Http\Controllers\TaskController;

use App\Models\ApiToken;
use App\Models\Board;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Все маршруты автоматически получают префикс /api
| и middleware-группу api.
|
*/


// =====================================================
// AUTHENTICATION
// =====================================================

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


// =====================================================
// BOARDS
// =====================================================

Route::prefix('boards')
    ->middleware([ 'board.access'])
    ->group(function () {


        // Шаблоны
        Route::get('/choose-template', [HomeController::class, 'chooseTemplate']);

        // Получение доски
        Route::get('{uuid}', [KanbanController::class, 'getBoard']);
        Route::get('/{uuid}/get', [BoardController::class, 'getBoard']);

        // Создание доски
        Route::post('/', [KanbanController::class, 'createBoard']);

        // Обновление доски
        Route::put('{uuid}', [BoardController::class, 'update'])
            ->middleware('dispatch.board');

        // Конфигурация доски
        Route::post('/{uuid}/config', [BoardController::class, 'setConfig']);

        // Обновление UUID
        Route::post('{uuid}/refresh-uuid', [BoardController::class, 'refreshUuid']);

        Route::get('{uuid}/financial-stats', [ClientFinancialStatsController::class, 'show']);

        Route::get('{uuid}/notes', [BoardNoteController::class, 'index']);
        Route::post('{uuid}/notes', [BoardNoteController::class, 'store']);
        Route::put('{uuid}/notes/{note}', [BoardNoteController::class, 'update']);
        Route::delete('{uuid}/notes/{note}', [BoardNoteController::class, 'destroy']);


        // Финансы клиента
        Route::get(
            '{uuid}/clients/{client}/finance',
            [BoardClientFinanceController::class, 'show']
        )->name('boards.clients.finance');

        Route::get('{uuid}/clients', [BoardClientsController::class, 'index']);
        Route::post('{uuid}/clients', [BoardClientsController::class, 'store']);
        Route::put('{uuid}/clients/{clientId}', [BoardClientsController::class, 'update']);
        Route::delete('{uuid}/clients/{clientId}', [BoardClientsController::class, 'destroy']);

        //    Route::get('{uuid}/clients/{clientId}/finance', [ClientFinanceController::class, 'index']);
        Route::post('{uuid}/clients/{clientId}/payments', [ClientFinanceController::class, 'storePayment']);
        Route::post('{uuid}/clients/{clientId}/invoices', [ClientFinanceController::class, 'storeInvoice']);

    /*    Route::delete(
            '/{uuid}/clients/{clientId}',
            [KanbanController::class, 'deleteClient']
        );*/


        // Источники лидов
        Route::get('{uuid}/lead-sources', [BoardController::class, 'getLeadSources']);

        // Экспорт
        Route::get('{board}/export', [BoardController::class, 'export']);

        // Применение шаблона
        Route::post('/{uuid}/apply-template', [HomeController::class, 'applyTemplate']);

        // Теги доски
        Route::get('{uuid}/tags', [TagController::class, 'index']);
        Route::post('{uuid}/tags', [TagController::class, 'store']);

        // Колонки доски
        Route::post('{uuid}/columns', [KanbanController::class, 'storeColumn']);

        // Переупорядочивание колонок
        Route::put('{uuid}/columns/reorder', [ColumnController::class, 'reorder'])
            ->middleware('dispatch.board');

        // Задачи доски
        Route::post('{uuid}/tasks', [KanbanController::class, 'storeTask']);


        /*
        |--------------------------------------------------------------------------
        | Напоминания
        |--------------------------------------------------------------------------
        */

        Route::prefix('{uuid}/reminders')->group(function () {

            // Все напоминания доски
            Route::get('/', [
                ClientReminderController::class,
                'index'
            ]);

            // Просмотр
            Route::post('/{reminderId}/view', [
                ClientReminderController::class,
                'markViewed'
            ]);

            // Завершение
            Route::post('/{reminderId}/complete', [
                ClientReminderController::class,
                'complete'
            ]);

            // Удаление
            Route::delete('/{reminderId}', [
                ClientReminderController::class,
                'destroy'
            ]);
        });



        // =================================================
        // ДОСТУП И СОТРУДНИКИ ДОСКИ
        // =================================================

        Route::get('{uuid}/access', [BoardAccessController::class, 'show']);

        Route::put('{uuid}/access', [BoardAccessController::class, 'updateAccess']);

        Route::post('{uuid}/access/members', [BoardAccessController::class, 'invite']);

        Route::post('{uuid}/access/members/bulk', [BoardAccessController::class, 'inviteBatch']);

        Route::patch(
            '{uuid}/access/members/{userId}',
            [BoardAccessController::class, 'updateMember']
        );

        Route::delete(
            '{uuid}/access/members/{userId}',
            [BoardAccessController::class, 'removeMember']
        );

        Route::get('{uuid}/access/roles', [BoardAccessController::class, 'roles']);
    });


// =====================================================
// ONLINE USERS
// =====================================================

Route::prefix('online')
    ->middleware([ 'board.access'])
    ->group(function () {

        Route::post('/heartbeat', [OnlineController::class, 'heartbeat']);

        Route::get('/{board_uuid}', [OnlineController::class, 'getOnline']);
    });


// =====================================================
// TEST CARDS
// =====================================================

Route::prefix('test')
    ->middleware(['board.access'])
    ->group(function () {

        Route::post('/card', [HomeController::class, 'testCards']);
    });


// =====================================================
// CARD MESSAGES
// =====================================================

Route::prefix('cards')
    ->middleware([ 'board.access'])
    ->group(function () {

        // История сообщений
        Route::get('/{cardId}/messages', [ChatController::class, 'index']);

        // Отправка сообщения
        Route::post('/{cardId}/send', [ChatController::class, 'store']);

        // Прочтение сообщения
        Route::post('/mark-as-read/{messageId}', [ChatController::class, 'markRead']);
    });


// =====================================================
// COLUMNS
// =====================================================

Route::prefix('columns')
    ->middleware([ 'board.access'])
    ->group(function () {

        // Обновление колонки
        Route::put('{column}', [KanbanController::class, 'updateColumn'])
            ->middleware('dispatch.board');

        // Удаление колонки
        Route::delete('{column}', [KanbanController::class, 'deleteColumn'])
            ->middleware('dispatch.board');

        // Переименование колонки
        Route::put('{column}/rename', [KanbanController::class, 'renameColumn'])
            ->middleware('dispatch.board');

        // Уведомления колонки
        Route::post('/{column}/notifications', [TaskController::class, 'updateNotifications']);

        // Задачи колонки
        Route::get('{column}/tasks', [TaskController::class, 'paginated'])
            ->middleware('dispatch.board');

        // Переупорядочивание задач
        Route::put('{column}/tasks/reorder', [TaskController::class, 'reorder'])
            ->middleware('dispatch.board');
    });


// =====================================================
// TASKS
// =====================================================

Route::prefix('tasks')
    ->middleware([ 'board.access'])
    ->group(function () {

        // Обновление задачи
        Route::put('{task}', [KanbanController::class, 'updateTask'])
            ->middleware('dispatch.board');

        // Удаление задачи
        Route::delete('{task}', [KanbanController::class, 'deleteTask'])
            ->middleware('dispatch.board');

        // Перемещение задачи
        Route::post('move', [KanbanController::class, 'moveTask'])
            ->middleware('dispatch.board');

        // Дублирование задачи
        Route::post('{task}/duplicate', [KanbanController::class, 'duplicate'])
            ->middleware('dispatch.board');

        // Отметить задачу просмотренной
        Route::post('{task}/view', [TaskController::class, 'markViewed']);
    });


// =====================================================
// TAGS
// =====================================================

Route::prefix('tags')
    ->middleware(['board.access'])
    ->group(function () {

        Route::delete('{tag}', [TagController::class, 'destroy']);
    });


// =====================================================
// CLIENTS
// =====================================================

Route::prefix('clients')
    ->middleware([ 'board.access'])
    ->group(function () {

        Route::get('/{clientId}/tasks', [App\Http\Controllers\Api\ClientController::class, 'getTasks']);
        // История активности клиента
        Route::get('/{client}/activities', [ClientController::class, 'activities']);

        // Экспорт клиента
        Route::get('/{client}/export', [ClientController::class, 'export']);
    });


// =====================================================
// AI — NOTES
// =====================================================

// =====================================================
// AI — АНАЛИЗ КЛИЕНТОВ, ЗАДАЧ И ЗАМЕТОК
// =====================================================

Route::prefix('ai')
    ->middleware([ 'throttle:10,1'])
    ->group(function () {

        // Анализ текста и извлечение клиентов
        Route::post('/clients/analyze', [
            AIClientController::class,
            'analyze',
        ])->name('ai.clients.analyze');

        Route::post('/clients/check-duplicates', [
            AIClientController::class,
            'checkDuplicates'
        ])->middleware('throttle:30,1');

        // Анализ текста и формирование задачи
        Route::post('/tasks/analyze', [
            AIClientController::class,
            'analyzeTask',
        ])->name('ai.tasks.analyze');

        // Улучшение заметки
        Route::post('/notes/improve', [
            AIClientController::class,
            'improveNote',
        ])->name('ai.notes.improve');

    });
// =====================================================
// PUSH NOTIFICATIONS
// =====================================================

Route::prefix('push')
    ->group(function () {

        Route::post('subscribe', [PushController::class, 'subscribe']);

        Route::get('test', [PushController::class, 'sendTest']);
    });


// =====================================================
// API TOKEN GENERATION
// =====================================================

// Выпуск API-токена доступен только владельцу доски
// или участнику с правом manage_settings.


Route::post('/token', function (Request $request, \App\Services\BoardAccess $access) {

    $request->validate([
        'uuid' => 'required|string|exists:boards,uuid',
    ]);

    $user = $request->user();

    abort_unless($user, 401);

    $board = Board::where('uuid', $request->uuid)->firstOrFail();

    abort_unless(
        $access->isOwner($board, $user)
        || in_array(
            'manage_settings',
            $access->permissions($board, $user),
            true
        ),
        403,
        'Только владелец или администратор может выпускать API-токены'
    );

    $plainToken = 'kb_' . Str::random(48);

    ApiToken::create([
        'board_id' => $board->id,
        'token' => hash('sha256', $plainToken),
        'abilities' => [
            'tasks.read',
            'tasks.write',
            'comments.write',
        ],
        'is_active' => true,
    ]);

    return response()->json([
        'token' => $plainToken,
    ]);

})
    ->middleware(['auth:sanctum', 'board.access']);


// =====================================================
// TASK COMMENTS AND ATTACHMENTS
// =====================================================

Route::prefix('task')
    ->middleware([ 'board.access'])
    ->group(function () {

        // Комментарии
        Route::get('{task}/comments', [TaskCommentController::class, 'index']);

        Route::post('{task}/comment', [TaskCommentController::class, 'store']);

        // Вложения
        Route::get('{task}/attachments', [TaskAttachmentController::class, 'index']);

        Route::post('{task}/attachments', [TaskAttachmentController::class, 'store']);

        Route::delete('{task}/attachments', [TaskAttachmentController::class, 'destroy']);

        // Принятие задачи
        Route::post('/{taskId}/accept', [TaskController::class, 'accept']);
    });


// Удаление комментариев
Route::delete(
    'comments/{comment}',
    [TaskCommentController::class, 'destroy']
)->middleware([ 'board.access']);


// Удаление вложения комментария
Route::delete(
    'comments/{comment}/attachment',
    [TaskCommentController::class, 'deleteAttachment']
)->middleware([ 'board.access']);


// =====================================================
// EXTERNAL API
// =====================================================

Route::middleware(['api.auth'])
    ->prefix('v1')
    ->group(function () {

        require_once __DIR__ . '/external-api.php';
    });


// =====================================================
// TEST WEBHOOKS
// =====================================================

Route::prefix('test')
    ->group(function () {

        Route::post('/webhook', [BoardController::class, 'testWebhook']);

        Route::post('/email', [BoardController::class, 'testEmail']);
    });
