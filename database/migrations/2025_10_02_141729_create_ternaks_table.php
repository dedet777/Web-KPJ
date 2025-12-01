<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi tabel ternaks.
     */
    public function up(): void
    {
        Schema::create('ternaks', function (Blueprint $table) {
            $table->id();
            $table->string('kpj')->nullable();
            $table->string('nik')->nullable();
            $table->string('nama')->nullable();
            $table->date('tgl_lahir')->nullable();
            $table->string('email')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('status')->nullable();
            $table->string('tps')->nullable();
            $table->text('alamat_tps')->nullable();
            $table->string('kelurahan')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('kabupaten')->nullable();
            $table->string('nama_pt')->nullable();
$table->decimal('saldo', 15, 2)->nullable();
$table->string('status_jmo')->nullable();
$table->string('keterangan')->nullable();

            $table->string('file_path')->nullable(); // simpan lokasi/nama file upload
            $table->timestamps();
        });
    }

    /**
     * Undo migrasi tabel ternaks.
     */
    public function down(): void
    {
        Schema::dropIfExists('ternaks');
    }
};
