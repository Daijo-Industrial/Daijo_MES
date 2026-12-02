<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OperatorUser extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'operator_user';

    protected $fillable = [
        'name',
        'password',
        'profile_picture',
        'department',
        'position',
    ];
}
