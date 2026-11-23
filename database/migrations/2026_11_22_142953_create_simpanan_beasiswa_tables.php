<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. REKENING UTAMA
        Schema::create('simpanan_beasiswas', function (Blueprint $table) {
            $table->id();
            $table->string('no_rek')->unique();
            $table->foreignId('member_id')->constrained('members');
            $table->date('tanggal_terdaftar');
            $table->decimal('saldo', 18, 2)->default(0);
            $table->string('status')->default('aktif');
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. PERIODE / SIKLUS SIMPANAN
        Schema::create('periode_simpanan_beasiswas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('simpanan_beasiswa_id')
                ->constrained('simpanan_beasiswas');

            $table->unsignedInteger('nomor_periode');

            $table->date('tanggal_mulai');
            $table->date('tanggal_jatuh_tempo');
            $table->date('tanggal_selesai')->nullable();

            $table->string('status')->default('berjalan');

            // Snapshot pengaturan periode
            $table->decimal('bunga_persen', 8, 4)->default(0.5);
            $table->decimal('admin_persen', 8, 4)->default(10);
            $table->decimal('denda_persen', 8, 4)->default(25);
            $table->decimal('minimum_saldo_bunga', 18, 2)->default(50000);
            $table->unsignedInteger('jangka_waktu_bulan')->default(12);

            // Ringkasan keuangan
            $table->decimal('saldo_awal', 18, 2)->default(0);
            $table->decimal('total_setoran', 18, 2)->default(0);
            $table->decimal('total_pokok_ditarik', 18, 2)->default(0);
            $table->decimal('total_bunga_kotor', 18, 2)->default(0);
            $table->decimal('total_biaya_admin', 18, 2)->default(0);
            $table->decimal('total_bunga_bersih', 18, 2)->default(0);
            $table->decimal('total_denda', 18, 2)->default(0);
            $table->decimal('saldo_akhir', 18, 2)->default(0);

            $table->date('tanggal_pencairan')->nullable();

            $table->timestamps();

            $table->unique(
                ['simpanan_beasiswa_id', 'nomor_periode'],
                'beasiswa_periode_unique'
            );
        });

        // 3. TRANSAKSI SIMPANAN
        Schema::create('trx_simpanan_beasiswas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('simpanan_beasiswa_id')
                ->constrained('simpanan_beasiswas');

            $table->foreignId('periode_id')
                ->constrained('periode_simpanan_beasiswas');

            $table->date('tanggal_trx');

            // setoran, penarikan, bunga, biaya_admin, denda
            $table->string('jenis');

            $table->decimal('nominal', 18, 2)->default(0);

            $table->decimal('saldo_sebelum', 18, 2)->default(0);
            $table->decimal('saldo_sesudah', 18, 2)->default(0);

            $table->decimal('bunga_kotor', 18, 2)->default(0);
            $table->decimal('biaya_admin', 18, 2)->default(0);
            $table->decimal('denda', 18, 2)->default(0);
            $table->decimal('dana_diterima', 18, 2)->default(0);

            $table->text('keterangan')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['simpanan_beasiswa_id', 'tanggal_trx']);
            $table->index(['periode_id', 'jenis']);
        });

        // 4. PERHITUNGAN BUNGA BULANAN
        Schema::create('bunga_simpanan_beasiswas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('periode_id')
                ->constrained('periode_simpanan_beasiswas');

            // Gunakan tanggal pertama bulan perhitungan
            $table->date('bulan');

            $table->decimal('saldo_akhir_bulan', 18, 2)->default(0);

            $table->decimal('bunga_persen', 8, 4)->default(0.5);
            $table->decimal('admin_persen', 8, 4)->default(10);

            $table->decimal('bunga_kotor', 18, 2)->default(0);
            $table->decimal('biaya_admin', 18, 2)->default(0);
            $table->decimal('bunga_bersih', 18, 2)->default(0);

            $table->timestamps();

            $table->unique(
                ['periode_id', 'bulan'],
                'beasiswa_bunga_bulan_unique'
            );
        });

        // 5. RIWAYAT PENGATURAN
        Schema::create('pengaturan_simpanan_beasiswa', function (Blueprint $table) {
            $table->id();

            $table->decimal('bunga_persen', 8, 4)->default(0.5);
            $table->decimal('admin_persen', 8, 4)->default(10);
            $table->decimal('denda_persen', 8, 4)->default(25);

            $table->decimal('minimum_saldo_bunga', 18, 2)->default(50000);

            $table->unsignedInteger('jangka_waktu_bulan')->default(12);

            $table->date('berlaku_mulai');
            $table->boolean('aktif')->default(true);

            $table->timestamps();

            $table->index(['aktif', 'berlaku_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bunga_simpanan_beasiswas');
        Schema::dropIfExists('trx_simpanan_beasiswas');
        Schema::dropIfExists('periode_simpanan_beasiswas');
        Schema::dropIfExists('pengaturan_simpanan_beasiswa');
        Schema::dropIfExists('simpanan_beasiswas');
    }
};
