<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = [
        'column_id',
        'client_id',
        'title',
        'board_id',
        'description',
        'priority',
        'due_date',
        'last_viewed_at',
        'labels',
        'attachments',
        'subtasks',
        'type',
        'data',
        'position',
        'custom_data'
    ];

    protected $casts = [
        'labels' => 'array',
        'data' => 'array',
        'subtasks' => 'array',
        'attachments' => 'array',
        'custom_data' => 'array',
        'type' => 'integer',
        'board_id' => 'integer',
        'client_id' => 'integer',
        'column_id' => 'integer',
        'due_date' => 'date',
        'last_viewed_at' => 'datetime'
    ];

    protected $with=["tags","messages","client"];

    public function board()
    {
        return $this->belongsTo(Board::class);
    }

    public function client()
    {
        // Задача ПРИНАДЛЕЖИТ клиенту (так как client_id теперь в таблице tasks)
        return $this->belongsTo(Client::class);
    }


    public function column()
    {
        return $this->belongsTo(Column::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class,"task_tag","task_id");
    }

    public function comments()
    {
        return $this->hasMany(TaskComment::class);
    }

    public function messages()
    {
        return $this->hasMany(CardMessage::class);
    }

}

