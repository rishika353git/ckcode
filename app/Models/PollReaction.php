<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PollReaction extends Model
{
    use HasFactory;

    protected $fillable = ['post_id', 'user_id', 'status'];

    public function poll()
    {
        return $this->belongsTo(Poll::class, 'post_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
