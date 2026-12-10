<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('part');
            $table->json('sizes')->nullable();
            $table->json('options')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['customer_id', 'part']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measurements');
    }
};