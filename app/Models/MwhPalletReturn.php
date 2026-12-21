<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MwhPalletReturn extends Model
{
    protected $fillable = ['incoming_header_id', 'outgoing_id', 'pallet_id', 'position_id', 'quantity'];

    public function incomingHeader()
    {
        return $this->belongsTo(MwhIncomingHeader::class, 'incoming_header_id');
    }

    public function pallet()
    {
        return $this->belongsTo(MwhPallet::class, 'pallet_id')->withTrashed();
    }

    public function position()
    {
        return $this->belongsTo(MwhPosition::class, 'position_id')->withTrashed();
    }
}
