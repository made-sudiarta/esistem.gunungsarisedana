<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sukarelas', function (Blueprint $table) {
            $table->string('nama_lengkap')->nullable()->after('no_rek');
            $table->text('alamat')->nullable()->after('nama_lengkap');
            $table->string('nik', 16)->nullable()->after('alamat');
            $table->string('pekerjaan')->nullable()->after('nik');
        });
    }

    public function down(): void
    {
        Schema::table('sukarelas', function (Blueprint $table) {
            $table->dropColumn([
                'nama_lengkap',
                'alamat',
                'nik',
                'pekerjaan',
            ]);
        });
    }
};