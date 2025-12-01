<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kpj extends Model
{
    use HasFactory;

    protected $table = 'kpjs'; // pastikan sama dengan nama tabel kamu di DB
    protected $fillable = [
        'nik',
        'nama',
        'tgl_lahir',
        'email',
        'no_hp',
        'status'
    ];
}
