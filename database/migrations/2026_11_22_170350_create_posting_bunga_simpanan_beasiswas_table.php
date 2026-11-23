
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posting_bunga_simpanan_beasiswas', function (Blueprint $table) {
            $table->id();

            $table->date('bulan');
            $table->dateTime('tanggal_posting');

            $table->unsignedInteger('jumlah_rekening')->default(0);

            $table->decimal('total_saldo', 18, 2)->default(0);
            $table->decimal('total_bunga_kotor', 18, 2)->default(0);
            $table->decimal('total_biaya_admin', 18, 2)->default(0);
            $table->decimal('total_bunga_bersih', 18, 2)->default(0);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('status')->default('posted');
            $table->text('keterangan')->nullable();

            $table->timestamps();

            $table->unique('bulan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posting_bunga_simpanan_beasiswas');
    }
};
