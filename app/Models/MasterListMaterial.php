<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MasterListMaterial extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'master_list_materials';

    protected $fillable = [
        'item_code',
        'item_description',
        'item_group',
        'preferred_supplier',
        'purchasing_uom',
    ];

    protected $casts = ['is_hidden' => 'boolean'];

    public function scopeSelectable(Builder $query): Builder
    {
        return $query->where('master_list_materials.is_hidden', false);
    }

    public function scopeMatchingCodeOrDescription(Builder $query, string $term): Builder
    {
        return $query->where(fn (Builder $match) => $match->where('item_code', 'like', "%{$term}%")
            ->orWhere('item_description', 'like', "%{$term}%"));
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->item_description;
    }

    public function getItemNameAttribute(): ?string
    {
        return $this->item_description;
    }
}
