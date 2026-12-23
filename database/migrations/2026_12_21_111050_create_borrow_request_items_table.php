<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('borrow_request_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('borrow_request_id')
            ->constrained()
            ->cascadeOnDelete();

            $table->foreignId('book_id')
            ->constrained()
            ->restrictOnDelete();

            $table->unsignedInteger('quantity');

            $table->date('due_date');

            $table->timestamp('returned_at')->nullable();

            $table->decimal('price_at_request', 10, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('borrow_request_items');
    }
};
