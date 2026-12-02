<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Sesuaikan tabel produksis agar mewakili 1 sesi adonan (4 kg / 4000 gram) untuk multi-jenis roti
        Schema::table('produksis', function (Blueprint $table) {
            // Hapus foreign key id_produk lama agar 1 sesi produksi bisa menghasilkan banyak jenis roti
            $table->dropForeign(['id_produk']);
            $table->dropColumn(['id_produk', 'jumlah_batch']);

            // Tambahkan total berat adonan dalam gram (default 4000 gram = 4 kg)
            $table->decimal('total_gram_adonan', 12, 2)->default(4000)->after('tanggal_produksi');
        });

        // 2. Buat tabel detail hasil berbagai jenis roti yang tercipta dari 1 sesi adonan 4 kg
        Schema::create('produksi_hasils', function (Blueprint $table) {
            $table->uuid('id_produksi_hasil')->primary();
            $table->foreignUuid('id_produksi')->constrained('produksis', 'id_produksi')->onDelete('cascade');
            $table->foreignUuid('id_produk')->constrained('produks', 'id_produk')->onDelete('restrict');
            $table->integer('jumlah_unit'); // Jumlah pcs roti jenis ini yang dihasilkan
            $table->decimal('berat_per_unit_gram', 10, 2)->default(0); // Berat adonan per pcs (opsional/otomatis)
            $table->bigInteger('alokasi_hpp')->default(0); // Porsi total biaya yang dibebankan ke jenis roti ini
            $table->bigInteger('hpp_per_unit')->default(0); // HPP per 1 pcs roti jenis ini
            $table->timestamps();
        });

        // 3. Tambahkan kolom jumlah_gram pada detail_produksis agar tercatat pemakaian dalam gram maupun satuan stok
        Schema::table('detail_produksis', function (Blueprint $table) {
            $table->decimal('jumlah_gram', 12, 2)->default(0)->after('id_stok');
        });
    }

    public function down(): void
    {
        Schema::table('detail_produksis', function (Blueprint $table) {
            $table->dropColumn('jumlah_gram');
        });

        Schema::dropIfExists('produksi_hasils');

        Schema::table('produksis', function (Blueprint $table) {
            $table->dropColumn('total_gram_adonan');
            $table->foreignUuid('id_produk')->nullable()->constrained('produks', 'id_produk')->onDelete('restrict');
            $table->decimal('jumlah_batch', 8, 2)->default(1);
        });
    }
};