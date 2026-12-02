<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('admin')->after('email');
        });

        Schema::create('tub_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_number')->unique();
            $table->string('client_name')->default('Choco-Latte');
            $table->date('ordered_at');
            $table->boolean('is_paid')->default(false);
            $table->decimal('amount_fcfa', 14, 0)->nullable();
            $table->string('ticket_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('ordered_at');
            $table->index('is_paid');
        });

        Schema::create('tub_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tub_order_id')->constrained()->cascadeOnDelete();
            $table->string('flavor', 120);
            $table->unsignedInteger('quantity_ordered');
            $table->decimal('kg_per_tub', 5, 2)->default(3);
            $table->timestamps();

            $table->index('flavor');
        });

        Schema::create('tub_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tub_order_id')->constrained()->cascadeOnDelete();
            $table->date('delivered_at');
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('delivered_at');
        });

        Schema::create('tub_delivery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tub_delivery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tub_order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity_delivered');
            $table->timestamps();
        });

        Schema::create('empty_tub_returns', function (Blueprint $table) {
            $table->id();
            $table->string('client_name')->default('Choco-Latte');
            $table->date('returned_at');
            $table->unsignedInteger('quantity_returned');
            $table->decimal('kg_per_tub', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('returned_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empty_tub_returns');
        Schema::dropIfExists('tub_delivery_items');
        Schema::dropIfExists('tub_deliveries');
        Schema::dropIfExists('tub_order_items');
        Schema::dropIfExists('tub_orders');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
