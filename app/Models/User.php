<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
   use HasApiTokens, HasFactory, Notifiable; // ✅ Include HasApiTokens
    // Mass assignable fields
    protected $fillable = [
        'firstname',
        'lastname',
        'email',
        'mobile',
        'password',
    ];

    // Hidden fields when serializing to arrays or JSON
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Casts
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
}
