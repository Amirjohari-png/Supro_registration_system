<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pendaftaran extends Model
{
    protected $table = 'pendaftaran';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'sukan_id',
        'tarikh_daftar',
        'status_pengesahan',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sukan()
    {
        return $this->belongsTo(AcaraSukan::class, 'sukan_id');
    }
}