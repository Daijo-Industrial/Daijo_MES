<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssemblyLineOperator extends Model
{
    use HasFactory;

    protected $table = 'assembly_line_operators';

    protected $fillable = [
        'nickname',
        'full_name',
        'gender',
        'default_line',
        'role_type',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $operator) {
            $operator->nickname = strtoupper(trim($operator->nickname));
            $operator->full_name = strtoupper(preg_replace('/\s+/', ' ', trim($operator->full_name)));
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getDisplayLabelAttribute(): string
    {
        if ($this->nickname && strtoupper($this->full_name) !== strtoupper($this->nickname)) {
            return "{$this->nickname} ({$this->full_name})";
        }

        return $this->nickname ?: $this->full_name;
    }
}
