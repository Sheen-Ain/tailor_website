<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('karigar_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karigar_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('mime', 50);
            $table->longText('content');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('karigar_photos'); }
};
