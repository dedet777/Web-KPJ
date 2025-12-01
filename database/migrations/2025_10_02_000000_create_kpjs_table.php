<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kpjs')) {
            Schema::create('kpjs', function (Blueprint $table) {
                $table->id();
                $table->string('kpj');
                $table->string('status')->nullable();
                $table->string('nama')->nullable();
                $table->string('nik')->nullable();
                $table->string('tempat_lahir')->nullable();
                $table->date('tgl_lahir')->nullable();
                $table->string('alamat')->nullable();
                $table->string('email')->nullable();
                $table->string('hp')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kpjs');
    }
};
