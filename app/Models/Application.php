<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'job_id',
        'resume_id',
        'cover_letter',
        'status',
        'applied_at',
    ];

    protected $casts = [
        'applied_at' => 'datetime',
    ];

    // Application belongs to one user
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Application belongs to one job
    public function job()
    {
        return $this->belongsTo(Job::class);
    }

    // Application belongs to one resume
    public function resume()
    {
        return $this->belongsTo(Resume::class);
    }
}
