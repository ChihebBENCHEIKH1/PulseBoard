<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_edges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('source_node_key', 64);
            $table->string('target_node_key', 64);
            $table->string('source_handle')->default('default');
            $table->string('condition_branch')->nullable();
            $table->timestamps();

            $table->unique(['workflow_id', 'source_node_key', 'target_node_key', 'source_handle'], 'edges_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_edges');
    }
};
