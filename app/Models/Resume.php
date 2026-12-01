<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Resume extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'file_path',
        'file_name',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    // Resume belongs to one user
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Resume can be used in many applications
    public function applications()
    {
        return $this->hasMany(Application::class);
    }
}
