<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->decimal('current_price', 10, 2);
            $table->decimal('old_price', 10, 2)->nullable();
            $table->text('purchase_url');
            $table->unsignedTinyInteger('installment_count')->nullable();
            $table->boolean('installment_is_interest_free')->default(false);
            $table->decimal('installment_amount', 10, 2)->nullable();
            $table->timestamps();

            $table->index(['offer_id', 'current_price']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_options');
    }
};
