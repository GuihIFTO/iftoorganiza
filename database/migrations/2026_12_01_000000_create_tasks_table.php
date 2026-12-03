<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 100);
            $table->string('subject', 60);
            $table->date('due_date');
            $table->boolean('completed')->default(false);
            // Identificador da tarefa que estava salva no navegador. Impede importar a mesma duas vezes.
            $table->string('imported_id', 64)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'imported_id']);
            $table->index(['user_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
