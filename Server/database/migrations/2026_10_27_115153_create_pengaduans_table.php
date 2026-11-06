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
        if (! Schema::hasTable('pengaduans')) {
            Schema::create('pengaduans', function (Blueprint $table) {
                $table->id('id_pengaduan');
                $table->unsignedBigInteger('instansi_id');
                $table->unsignedBigInteger('id_users');
                $table->string('judul_pengaduan');
                $table->text('isi_pengaduan');
                $table->string('status_pengaduan')->default('pending');
                $table->timestamps();
            });
        }

        if (! Schema::hasForeignKey('pengaduans', ['instansi_id'])) {
            Schema::table('pengaduans', function (Blueprint $table) {
                $table->foreign('instansi_id')->references('instansi_id')->on('instansis')->restrictOnDelete();
            });
        }

        if (! Schema::hasForeignKey('pengaduans', ['id_users'])) {
            Schema::table('pengaduans', function (Blueprint $table) {
                $table->foreign('id_users')->references('id_users')->on('users')->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaduans');
    }
};
