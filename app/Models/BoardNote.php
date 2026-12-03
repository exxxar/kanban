<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BoardNote extends Model
{
    protected $fillable = ['board_id', 'title', 'content', 'created_by'];

    public function board()
    {
        return $this->belongsTo(Board::class);
    }
}
