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
        Schema::create('broadcast_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel')->default('both'); // 'email', 'notification', 'both'
            $table->string('target_audience')->default('subscribers'); // 'subscribers', 'users', 'all'
            $table->string('title');
            $table->text('short_description')->nullable();
            $table->longText('description');
            $table->json('product_ids')->nullable();
            $table->string('email_delay')->default('random_1_5'); // 'none', '2', '5', '10', 'random_1_5', 'random_5_10'
            $table->unsignedInteger('recipients_count')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->string('status')->default('queued'); // 'queued', 'processing', 'completed', 'failed'
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broadcast_campaigns');
    }
};
