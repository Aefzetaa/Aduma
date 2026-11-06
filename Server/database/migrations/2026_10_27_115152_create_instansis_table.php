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
        Schema::create('instansis', function (Blueprint $table) {
            $table->bigIncrements('instansi_id');
            $table->string('nama_instansi');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('instansi_id')->references('instansi_id')->on('instansis')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasForeignKey('users', ['instansi_id'])) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['instansi_id']);
            });
        }

        Schema::dropIfExists('instansis');
    }
};
