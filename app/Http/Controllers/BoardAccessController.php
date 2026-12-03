<?php

namespace App\Http\Controllers;

use App\Mail\BoardAccessInvitation;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\User;
use App\Services\BoardAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

class BoardAccessController extends Controller
{
    public function __construct(private BoardAccess $access) {}

    private function board(string $uuid): Board
    {
        return Board::where('uuid', $uuid)->firstOrFail();
    }

    /**
     * Для старых открытых досок без owner_id назначаем владельцем первого
     * авторизованного пользователя, который явно открывает управление доступом.
     *
     * Закрытую доску без владельца автоматически никому не передаём:
     * доступ остаётся только у уже назначенного участника с manage_members.
     */
    private function requireManager(Board $board, Request $request): void
    {
        $user = $request->user();
        abort_unless($user, 401, 'Необходимо войти в систему');

        if (!$board->owner_id && !$this->access->isClosed($board)) {
            DB::transaction(function () use ($board, $user) {
                $lockedBoard = Board::whereKey($board->id)->lockForUpdate()->firstOrFail();

                if (!$lockedBoard->owner_id && !$this->access->isClosed($lockedBoard)) {
                    $lockedBoard->owner_id = $user->id;
                    $lockedBoard->save();
                }

                $board->refresh();
            });
        }

        $isManager = $this->access->isOwner($board, $user)
            || in_array('manage_members', $this->access->permissions($board, $user), true);

        abort_unless(
            $isManager,
            403,
            $board->owner_id
                ? 'Управлять сотрудниками может только владелец или администратор доски'
                : 'У этой закрытой доски не назначен владелец. Обратитесь к администратору системы для восстановления доступа.'
        );
    }

    public function show(Request $request, string $uuid)
    {
        $board = $this->board($uuid);

        // Доступ к форме закрепления доски должен работать до регистрации.
        if (!$request->user()) {
            return response()->json([
                'claim_required' => !$board->owner_id && !$this->access->isClosed($board),
                'access_denied' => !$board->owner_id && $this->access->isClosed($board),
                'closed' => $this->access->isClosed($board),
                'owner_id' => $board->owner_id,
                'is_owner' => false,
                'members' => [],
                'roles' => BoardAccess::ROLE_PERMISSIONS,
            ]);
        }

        $this->requireManager($board, $request);

        return response()->json([
            'claim_required' => false,
            'closed' => $this->access->isClosed($board),
            'owner_id' => $board->owner_id,
            'is_owner' => $this->access->isOwner($board, $request->user()),
            'members' => BoardMember::with('user:id,name,email')
                ->where('board_id', $board->id)
                ->orderBy('created_at')
                ->get()
                ->map(fn ($member) => [
                    'user_id' => $member->user_id,
                    'name' => $member->user?->name,
                    'email' => $member->user?->email,
                    'role' => $member->role,
                    'permissions' => $member->permissions,
                    'invitation_status' => $member->invitation_status,
                    'invited_at' => $member->invited_at,
                    'invitation_error' => $member->invitation_error,
                ]),
            'roles' => BoardAccess::ROLE_PERMISSIONS,
        ]);
    }

    /**
     * Закрепляет открытую доску без владельца за новым или существующим
     * пользователем и сразу создаёт авторизованную сессию.
     */
    public function claim(Request $request, string $uuid)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $email = mb_strtolower(trim($data['email']));
        $authenticatedUser = $request->user();

        if ($authenticatedUser && mb_strtolower($authenticatedUser->email) !== $email) {
            return response()->json([
                'message' => 'Вы уже вошли под другой учётной записью. Выйдите из неё или используйте её email.',
            ], 422);
        }

        $user = DB::transaction(function () use ($uuid, $email, $data, $authenticatedUser) {
            $board = Board::where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            abort_if($board->owner_id, 409, 'У этой доски уже есть владелец.');
            abort_if($this->access->isClosed($board), 409, 'Закрытую доску без владельца нельзя закрепить самостоятельно.');

            $user = $authenticatedUser ?: User::whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user) {
                if (mb_strtolower($user->email) !== $email || !Hash::check($data['password'], $user->password)) {
                    abort(422, 'Этот email уже зарегистрирован. Проверьте пароль.');
                }
            } else {
                $user = User::create([
                    'name' => Str::before($email, '@'),
                    'email' => $email,
                    'password' => Hash::make($data['password']),
                ]);
            }

            $board->owner_id = $user->id;
            $board->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'status' => 'ok',
            'owner_id' => $user->id,
            'redirect_url' => url('/board/' . $uuid),
            'message' => 'Доска закреплена за вами. Вы вошли в систему.',
        ]);
    }

    public function updateAccess(Request $request, string $uuid)
    {
        $data = $request->validate([
            'closed' => 'required|boolean',
        ]);

        $board = $this->board($uuid);
        $user = $request->user();

        abort_unless($user, 401, 'Необходимо войти в систему');

        // На открытой старой доске первый пользователь, включающий закрытый режим,
        // становится её владельцем. Закрытую доску без владельца не перехватываем.
        if (!$board->owner_id && !$this->access->isClosed($board)) {
            $board->owner_id = $user->id;
        } else {
            $this->requireManager($board, $request);
        }

        $config = $board->config ?? [];
        data_set($config, 'access.closed', (bool) $data['closed']);

        $board->config = $config;
        $board->save();

        return response()->json([
            'closed' => (bool) $data['closed'],
            'owner_id' => $board->owner_id,
        ]);
    }

    public function invite(Request $request, string $uuid)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'role' => 'required|in:admin,manager,viewer',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:view,create,update,delete,manage_members,manage_settings',
        ]);

        return $this->inviteOne($this->board($uuid), $request, $data);
    }

    public function inviteBatch(Request $request, string $uuid)
    {
        $data = $request->validate([
            'emails' => 'required|array|min:1|max:100',
            'emails.*' => 'required|email|max:255',
            'role' => 'required|in:admin,manager,viewer',
        ]);

        $board = $this->board($uuid);
        $this->requireManager($board, $request);

        $results = [];

        foreach (array_unique(array_map(
            fn ($email) => mb_strtolower(trim($email)),
            $data['emails']
        )) as $email) {
            $results[] = $this->inviteOne($board, $request, [
                'email' => $email,
                'role' => $data['role'],
                'permissions' => null,
            ])->getData(true);
        }

        return response()->json([
            'processed' => count($results),
            'mail_sent' => collect($results)->where('mail_sent', true)->count(),
            'mail_failed' => collect($results)->where('mail_sent', false)->count(),
            'results' => $results,
        ]);
    }

    /**
     * Членство и роль сохраняются до попытки отправить письмо.
     * Повторное приглашение обновляет роль/права существующей записи.
     */
    private function inviteOne(Board $board, Request $request, array $data)
    {
        $this->requireManager($board, $request);

        $email = mb_strtolower(trim($data['email']));

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user) {
            $user = User::create([
                'name' => Str::before($email, '@'),
                'email' => $email,
                'password' => Str::random(64),
            ]);
        }

        $member = BoardMember::updateOrCreate(
            ['board_id' => $board->id, 'user_id' => $user->id],
            [
                'role' => $data['role'],
                'permissions' => $data['permissions'] ?? null,
                'invitation_status' => 'pending',
                'invitation_error' => null,
            ]
        );

        $mailSent = false;
        $mailError = null;

        try {
            $token = Password::broker()->createToken($user);
            $passwordSetupUrl = url(
                '/reset-password/' . $token . '?email=' . urlencode($user->email)
            );
            $loginUrl = url('/board/' . $board->uuid);

            Mail::to($user->email)->send(new BoardAccessInvitation(
                board: $board,
                recipientName: $user->name ?: $user->email,
                recipientEmail: $user->email,
                loginUrl: $loginUrl,
                passwordSetupUrl: $passwordSetupUrl,
                roleLabel: $this->roleLabel($member->role),
            ));

            $mailSent = true;
            $member->update([
                'invitation_status' => 'sent',
                'invited_at' => now(),
                'invitation_error' => null,
            ]);
        } catch (Throwable $e) {
            $mailError = 'Не удалось отправить письмо. Доступ и выбранная роль сохранены.';

            $member->update([
                'invitation_status' => 'failed',
                'invitation_error' => Str::limit($e->getMessage(), 500),
            ]);

            Log::error('Board invitation email failed', [
                'board_id' => $board->id,
                'user_id' => $user->id,
                'email' => $user->email,
                'exception' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'status' => $mailSent ? 'sent' : 'saved_mail_failed',
            'mail_sent' => $mailSent,
            'email' => $user->email,
            'user_id' => $user->id,
            'role' => $member->role,
            'member' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $member->role,
                'permissions' => $member->permissions,
                'invitation_status' => $member->invitation_status,
                'invited_at' => $member->invited_at,
                'invitation_error' => $member->invitation_error,
            ],
            'message' => $mailSent
                ? 'Сотрудник добавлен, письмо с доступом отправлено.'
                : $mailError,
        ]);
    }

    private function roleLabel(string $role): string
    {
        return [
            'admin' => 'Администратор',
            'manager' => 'Менеджер',
            'viewer' => 'Наблюдатель',
        ][$role] ?? $role;
    }

    public function updateMember(Request $request, string $uuid, int $userId)
    {
        $board = $this->board($uuid);
        $this->requireManager($board, $request);

        $data = $request->validate([
            'role' => 'sometimes|in:admin,manager,viewer',
            'permissions' => 'nullable|array',
            'permissions.*' => 'in:view,create,update,delete,manage_members,manage_settings',
        ]);

        $member = BoardMember::where('board_id', $board->id)
            ->where('user_id', $userId)
            ->firstOrFail();

        abort_if(
            (int) $board->owner_id === $userId,
            422,
            'Нельзя изменять роль владельца доски'
        );

        $member->update($data);

        return response()->json([
            'status' => 'ok',
            'member' => $member->fresh()->load('user:id,name,email'),
        ]);
    }

    public function removeMember(Request $request, string $uuid, int $userId)
    {
        $board = $this->board($uuid);
        $this->requireManager($board, $request);

        abort_if(
            (int) $board->owner_id === $userId,
            422,
            'Нельзя удалить владельца доски'
        );

        BoardMember::where('board_id', $board->id)
            ->where('user_id', $userId)
            ->delete();

        return response()->json(['status' => 'ok']);
    }

    public function roles(Request $request, string $uuid)
    {
        $board = $this->board($uuid);
        $this->requireManager($board, $request);

        return response()->json(BoardAccess::ROLE_PERMISSIONS);
    }
}
