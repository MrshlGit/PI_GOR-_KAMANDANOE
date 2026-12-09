<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('detail_items') || Schema::hasColumn('detail_items', 'id_pembayaran')) {
            return;
        }

        Schema::table('detail_items', function (Blueprint $table): void {
            $table->string('id_pembayaran')->nullable()->index();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('detail_items') || ! Schema::hasColumn('detail_items', 'id_pembayaran')) {
            return;
        }

        Schema::table('detail_items', function (Blueprint $table): void {
            $table->dropColumn('id_pembayaran');
        });
    }
};
