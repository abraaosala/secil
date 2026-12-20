<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Auth;

use Illuminate\Database\Eloquent\Model;

final class User extends Model
{
    protected $table = 'user';

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
    ];
}
