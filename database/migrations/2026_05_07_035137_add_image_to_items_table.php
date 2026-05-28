<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('image')->nullable()->after('description');
        });

        Schema::table('stock_ins', function (Blueprint $table) {
            $table->string('image')->nullable()->after('notes');
        });

        Schema::table('stock_outs', function (Blueprint $table) {
            $table->string('image')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('image');
        });
        Schema::table('stock_ins', function (Blueprint $table) {
            $table->dropColumn('image');
        });
        Schema::table('stock_outs', function (Blueprint $table) {
            $table->dropColumn('image');
        });
    }

    protected $fillable = [
        'code',
        'name',
        'description',
        'image',
        'unit',
        'stock',
        'minimum_stock',
        'price',
        'supplier_id',
        'division_id',
        'location',
        'is_active'
    ];
};
