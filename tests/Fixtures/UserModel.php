<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Architecture\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class UserModel extends Model
{
    protected $guarded = [];

    protected $hidden = ['password'];

    protected $casts = ['active' => 'boolean'];
}
