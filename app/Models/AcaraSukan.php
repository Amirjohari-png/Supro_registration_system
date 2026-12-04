<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcaraSukan extends Model
{
    protected $table = 'acara_sukan';
    public $timestamps = false;

    protected $fillable = [
        'nama_sukan',
        'kategori',
        'kuota_maksimum',
        'status',
    ];
}