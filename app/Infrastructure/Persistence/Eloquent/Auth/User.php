<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Auth;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Traits\HasRoles;

final class User extends Model
{
    use HasRoles;

    protected $table = 'user';

    public $guard_name = 'web';

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
    ];
}
