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
        Schema::create('rekognisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->string('nama_kegiatan');
            $table->enum('bidang',['kompetisi','pengakuan','penghargaan','organisasi','hasil_karya','kewirausahaan','aksi_kemanusiaan']);
            $table->enum('kategori',['internasional','regional','nasional','provinsi','lokal_pt']);
            $table->text('deskripsi');
            $table->string('bukti_sertifikat');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rekognisi');
    }
};
