<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobSeekerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'address',
        'date_of_birth',
        'gender',
        'bio',
        'education',
        'experience_years',
    ];

    // Profile belongs to one user
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
