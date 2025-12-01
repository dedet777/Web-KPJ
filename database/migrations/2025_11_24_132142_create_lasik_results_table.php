<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('lasik_results', function (Blueprint $table) {
            $table->id();
            $table->string('kpj')->nullable();
            $table->string('nik')->index();
            $table->string('nama');
            $table->string('tgl_lahir')->nullable();
            $table->string('email')->nullable();
            $table->string('no_hp')->nullable();
            $table->string('status')->nullable();
            $table->string('tps')->nullable();
            $table->string('alamat_tps')->nullable();
            $table->string('kelurahan')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('kabupaten')->nullable();
            $table->string('status_lasik')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('lasik_results');
    }
};
