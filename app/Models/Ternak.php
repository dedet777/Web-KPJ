<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ternak extends Model
{
    use HasFactory;

    protected $fillable = [
        'kpj', 'nik', 'nama', 'tgl_lahir', 'email', 'no_hp', 'status',
        'tps', 'alamat_tps', 'kelurahan', 'kecamatan', 'kabupaten',
        'nama_pt', 'saldo', 'status_jmo', 'keterangan', 'file_path'
    ];
}
