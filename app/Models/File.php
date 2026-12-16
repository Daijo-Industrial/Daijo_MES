<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    use HasFactory;

    protected $casts = ['is_active' => 'boolean'];

    protected $fillable = [
        'item_code',
        'name',
        'mime_type',
        'size',
    ];
}
