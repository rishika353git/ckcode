<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hashtag extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'useCount'
];

    public function normalposts()
    {
        return $this->morphedByMany(ForumNormalPost::class, 'postable', 'hashtag_post');
    }

    public function kudos()
    {
        return $this->morphedByMany(Kudo::class, 'postable', 'hashtag_post');
    }

    public function welcome()
    {
        return $this->morphedByMany(Welcome::class, 'postable', 'hashtag_post');
    }

    public function newposition()
    {
        return $this->morphedByMany(NewPosition::class, 'postable', 'hashtag_post');
    }

    public function education()
    {
        return $this->morphedByMany(Education::class, 'postable', 'hashtag_post');
    }
    public function services()
    {
        return $this->morphedByMany(Services::class, 'postable', 'hashtag_post');
    }
public function eventoffline()
{
    return $this->morphedByMany(ForumOfflineEventPost::class, 'postable', 'hashtag_post');
}

public function eventonline()
{
    return $this->morphedByMany(ForumOnlineEventPost::class, 'postable', 'hashtag_post');
}

    public function certificates(){
        return $this->morphedByMany(Certificate::class, 'postable', 'hashtag_post');
    }
    public function workaniversary(){
        return $this->morphedByMany(WorkAniversary::class, 'postable', 'hashtag_post');
    }

// Method to get the total count of posts associated with this hashtag
      public function getTotalCountAttribute()
    {
          return $this->normalposts()->count() + $this->kudos()->count() + $this->welcome()->count() + $this->newposition()->count() + $this->education()->count() + $this->services()->count() + $this->eventoffline()->count() + $this->eventonline()->count() + $this->certificates()->count() + $this->workaniversary()->count();
    }


    // Hashtag.php

public function allPosts()
{
    return $this->normalposts()->get()
        ->merge($this->kudos()->get())
        ->merge($this->welcome()->get())
        ->merge($this->newposition()->get())
        ->merge($this->education()->get())
        ->merge($this->services()->get())
        ->merge($this->eventoffline()->get())
        ->merge($this->eventonline()->get())
        ->merge($this->certificates()->get())
        ->merge($this->workaniversary()->get());
}

}
