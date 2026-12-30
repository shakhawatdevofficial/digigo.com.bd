<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('keeps_cookie')->default(false);
            $table->char('fingerprint', 40);
            $table->string('ip', 45)->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('region', 150)->nullable();
            $table->string('city', 150)->nullable();
            $table->string('isp', 191)->nullable();
            $table->string('device', 10);
            $table->string('os', 30);
            $table->string('browser', 40);
            $table->string('user_agent', 500);
            $table->string('source', 150);
            $table->string('first_path');
            $table->string('last_path');
            $table->unsignedInteger('page_views')->default(0);
            $table->dateTime('first_seen_at');
            $table->dateTime('last_seen_at');

            $table->index('last_seen_at');
            $table->index(['fingerprint', 'last_seen_at']);
        });

        Schema::create('visitor_page_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path');
            $table->string('title')->nullable();
            // Set only while a view is credited to a look-alike visitor (see VisitorTracker)
            $table->uuid('pending_uuid')->nullable()->index();
            $table->string('pending_source', 150)->nullable();
            $table->dateTime('created_at');

            // Holds every column the charts read, so they never touch the table itself
            $table->index(['created_at', 'visitor_id', 'path']);
            $table->index(['visitor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_page_views');
        Schema::dropIfExists('visitors');
    }
};
