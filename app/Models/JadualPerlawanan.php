<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadualPerlawanan extends Model
{
   protected $table = 'jadual_perlawanan';
protected $guarded = [];
protected $casts = ['tarikh' => 'date'];

public function acara()
{
    return $this->belongsTo(AcaraSukan::class, 'acara_sukan_id');
}
}
