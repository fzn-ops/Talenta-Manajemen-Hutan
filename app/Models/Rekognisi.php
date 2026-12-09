<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rekognisi extends Model
{
    //
    protected $table = 'rekognisi';
    protected $fillable = [
        'id_user',
        'nama_kegiatan',
        'bidang',
        'kategori',
        'deskripsi',
        'bukti_sertifikat',
        'created_at',
        'updated_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }   
}
