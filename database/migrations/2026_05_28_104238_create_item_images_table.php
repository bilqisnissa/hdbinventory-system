<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('item_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->integer('order')->default(0); // urutan foto
            $table->boolean('is_primary')->default(false); // foto utama
            $table->timestamps();
        });

        // Hapus kolom image lama dari items (opsional)
        // Schema::table('items', function (Blueprint $table) {
        //     $table->dropColumn('image');
        // });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_images');
    }
};