<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void
{
    Schema::create('uploads', function (Blueprint $table) {
        $table->id();
        $table->string('nama_file');
        $table->string('path');
        $table->timestamps();
    });

    Schema::table('ternaks', function (Blueprint $table) {
        $table->unsignedBigInteger('upload_id')->nullable()->after('id');
        $table->foreign('upload_id')->references('id')->on('uploads')->onDelete('cascade');
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uploads');
    }
};
