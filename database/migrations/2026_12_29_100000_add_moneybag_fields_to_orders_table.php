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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('moneybag_session_id')->nullable()->after('dgepay_channel');
            $table->string('moneybag_txn_id')->nullable()->unique()->after('moneybag_session_id');
            $table->string('moneybag_reference_id')->nullable()->after('moneybag_txn_id');
            $table->string('moneybag_channel')->nullable()->after('moneybag_reference_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['moneybag_txn_id']);
            $table->dropColumn(['moneybag_session_id', 'moneybag_txn_id', 'moneybag_reference_id', 'moneybag_channel']);
        });
    }
};
