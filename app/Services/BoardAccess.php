<?php

namespace App\Services;

use App\Models\Board;
use App\Models\BoardMember;
use App\Models\User;

class BoardAccess
{
    public const ROLE_PERMISSIONS = [
        'admin' => ['view', 'create', 'update', 'delete', 'manage_members', 'manage_settings'],
        'manager' => ['view', 'create', 'update', 'delete'],
        'viewer' => ['view'],
    ];

    public function isClosed(Board $board): bool
    {
        return (bool) data_get($board->config ?? [], 'access.closed', false);
    }

    public function isOwner(Board $board, ?User $user): bool
    {
        return $user !== null
            && $board->owner_id !== null
            && (int) $board->owner_id === (int) $user->id;
    }

    public function permissions(Board $board, User $user): array
    {
        if ($this->isOwner($board, $user)) {
            return self::ROLE_PERMISSIONS['admin'];
        }

        $member = BoardMember::query()
            ->where('board_id', $board->id)
            ->where('user_id', $user->id)
            ->first();

        if (!$member) {
            return [];
        }

        return $member->permissions ?? (self::ROLE_PERMISSIONS[$member->role] ?? []);
    }

    public function allows(Board $board, ?User $user, string $permission): bool
    {
        // Открытая доска доступна всем по обычным операциям.
        // Управление участниками и настройками дополнительно защищается контроллером.
        if (!$this->isClosed($board)) {
            return true;
        }

        if (!$user) {
            return false;
        }

        return in_array($permission, $this->permissions($board, $user), true);
    }

    public function requirePermission(Board $board, ?User $user, string $permission): void
    {
        abort_unless(
            $this->allows($board, $user, $permission),
            403,
            'Нет прав для выполнения этого действия'
        );
    }
}
