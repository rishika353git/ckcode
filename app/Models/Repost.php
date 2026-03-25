<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Repost extends Model
{

     protected $table = 'reposts';
    use HasFactory;
    protected $fillable = ['user_id', 'post_id','description', 'post_type',];

     public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    
}
