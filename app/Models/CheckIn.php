<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Court;
use App\Models\SubCourt;

class CheckIn extends Model
{
    use HasFactory;
    protected $table = 'checkin';
    protected $primaryKey = 'id';
    protected $fillable = [
        'user_id',
        'court',      // court id
        'sub_court',  // sub_court id
        'visit_time',
        'expiry_time',
        'reason_to_visit',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function courtRelation()
    {
        return $this->belongsTo(Court::class, 'court'); // 'court' is the foreign key in checkin table
    }

    public function subCourtRelation()
    {
        return $this->belongsTo(SubCourt::class, 'sub_court'); // 'sub_court' is the foreign key
    }
}
