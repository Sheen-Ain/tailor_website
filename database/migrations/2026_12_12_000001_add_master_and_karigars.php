<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->unsignedTinyInteger('master_slot')->nullable()->unique());
        Schema::create('karigars', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 30)->nullable();
            $table->string('specialty', 150)->nullable();
            $table->string('address', 500)->nullable();
            $table->text('note')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedTinyInteger('master_slot')->nullable()->unique();
            $table->timestamps();
        });
        DB::table('karigars')->insert(['name' => 'Master', 'master_slot' => 1, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        Schema::create('dress_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('piece');
            $table->foreignId('karigar_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['order_item_id', 'piece']);
        });
        DB::table('order_items')->orderBy('id')->chunkById(100, function ($items) {
            foreach ($items as $item) {
                for ($piece = 1; $piece <= $item->quantity; $piece++) {
                    DB::table('dress_assignments')->insert(['order_item_id' => $item->id, 'piece' => $piece, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dress_assignments');
        Schema::dropIfExists('karigars');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('master_slot'));
    }
};
