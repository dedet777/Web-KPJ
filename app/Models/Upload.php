<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{
    use HasFactory;

    protected $fillable = ['nama_file', 'path'];

    public function ternaks()
    {
        return $this->hasMany(Ternak::class, 'upload_id');
    }
}
