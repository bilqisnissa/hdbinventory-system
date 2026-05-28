<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Tambah kolom ke stock_ins
        Schema::table('stock_ins', function (Blueprint $table) {
            $table->enum('item_condition', ['new', 'used', 'cannibal'])->default('new')->after('notes');
        });

        // Tambah kolom ke stock_outs
        Schema::table('stock_outs', function (Blueprint $table) {
            $table->enum('usage_type', ['sell', 'rental'])->default('sell')->after('notes');
            $table->string('renter_name')->nullable()->after('usage_type');
            $table->date('rental_return_date')->nullable()->after('renter_name');
            $table->boolean('is_returned')->default(false)->after('rental_return_date');
            $table->timestamp('returned_at')->nullable()->after('is_returned');
        });
    }

    public function down(): void
    {
        Schema::table('stock_ins', function (Blueprint $table) {
            $table->dropColumn('item_condition');
        });
        Schema::table('stock_outs', function (Blueprint $table) {
            $table->dropColumn(['usage_type', 'renter_name', 'rental_return_date', 'is_returned', 'returned_at']);
        });
    }
};