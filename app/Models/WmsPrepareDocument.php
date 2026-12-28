<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WmsPrepareDocument extends Model
{
    protected $fillable = ['do_reference', 'picking_lines'];

    protected $casts = ['picking_lines' => 'array'];

    public function pallets()
    {
        return $this->hasMany(WmsPalletForm::class, 'prepare_document_id');
    }
}
