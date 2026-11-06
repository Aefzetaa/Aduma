<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $cutoff = now()->subMinutes(5)->toDateTimeString();

        DB::table('pengaduans')
            ->where('status_pengaduan', 'pending')
            ->where('created_at', '<=', $cutoff)
            ->update(['status_pengaduan' => 'terkirim']);

        DB::table('pengaduans')
            ->where('status_pengaduan', 'pending')
            ->where('created_at', '>', $cutoff)
            ->update(['status_pengaduan' => 'menunggu_kirim']);

        Schema::table('pengaduans', function (Blueprint $table): void {
            $table->string('status_pengaduan')->default('menunggu_kirim')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('pengaduans')
            ->whereIn('status_pengaduan', ['terkirim', 'menunggu_kirim'])
            ->update(['status_pengaduan' => 'pending']);

        Schema::table('pengaduans', function (Blueprint $table): void {
            $table->string('status_pengaduan')->default('pending')->change();
        });
    }
};
