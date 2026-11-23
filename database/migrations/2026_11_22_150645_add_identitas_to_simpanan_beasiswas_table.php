<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('simpanan_beasiswas', function (Blueprint $table) {
            $table->string('nik', 20)->nullable()->after('member_id');
            $table->string('nama_lengkap')->nullable()->after('nik');
            $table->string('pekerjaan')->nullable()->after('nama_lengkap');
            $table->string('tempat_lahir')->nullable()->after('pekerjaan');
            $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            $table->text('alamat')->nullable()->after('tanggal_lahir');
        });
    }

    public function down(): void
    {
        Schema::table('simpanan_beasiswas', function (Blueprint $table) {
            $table->dropColumn([
                'nik',
                'nama_lengkap',
                'pekerjaan',
                'tempat_lahir',
                'tanggal_lahir',
                'alamat',
            ]);
        });
    }
};
