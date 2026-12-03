<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Универсальное напоминание, привязанное к любой карточке Kanban.
 * Имя класса оставлено ClientReminder для совместимости с текущим кодом.
 */
class ClientReminder extends Model
{
    protected $table = 'board_reminders';

    protected $fillable = [
        'board_id',
        'task_id',
        'client_id',
        'title',
        'goal',
        'due_at',
        'recipients',
        'created_by',
        'viewed_at',
        'completed_at',
        'email_sent_at',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'recipients' => 'array',
        'viewed_at' => 'datetime',
        'completed_at' => 'datetime',
        'email_sent_at' => 'datetime',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(Board::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
