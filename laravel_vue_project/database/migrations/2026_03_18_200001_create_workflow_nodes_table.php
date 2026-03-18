<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('node_key', 64);
            $table->string('type');
            $table->string('definition_class');
            $table->string('label');
            $table->json('config')->nullable();
            $table->json('position')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['workflow_id', 'node_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_nodes');
    }
};
