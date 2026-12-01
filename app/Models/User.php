<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'password',
        'phone',
        'profile_image',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // User belongs to one role
    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    // User has one job seeker profile
    public function jobSeekerProfile()
    {
        return $this->hasOne(JobSeekerProfile::class);
    }

    // User has many resumes
    public function resumes()
    {
        return $this->hasMany(Resume::class);
    }

    // User has many job applications
    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    // User has many saved jobs
    public function savedJobs()
    {
        return $this->hasMany(SavedJob::class);
    }

    // Admin can create many jobs
    public function createdJobs()
    {
        return $this->hasMany(Job::class, 'admin_id');
    }
}