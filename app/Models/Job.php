<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Job extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'category_id',
        'admin_id',
        'title',
        'description',
        'requirements',
        'location',
        'salary_min',
        'salary_max',
        'employment_type',
        'deadline',
        'status',
    ];

    protected $casts = [
        'salary_min' => 'decimal:2',
        'salary_max' => 'decimal:2',
        'deadline' => 'date',
    ];

    // Job belongs to one company
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // Job belongs to one category
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Job was created by an admin
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    // Job has many applications
    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    // Job can be saved by many users
    public function savedJobs()
    {
        return $this->hasMany(SavedJob::class);
    }
}
