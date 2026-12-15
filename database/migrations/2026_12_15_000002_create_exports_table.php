<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();          // dueño del ZIP
            $table->foreignId('source_user_id')->nullable()->constrained('users')->nullOnDelete(); // de quién son los archivos (panel admin)
            $table->string('name');                       // nombre del ZIP: facturas-2026-12-15_103000.zip
            $table->string('status', 20)->default('pendiente'); // pendiente | listo | error
            $table->string('path')->nullable();           // exports/{user}/{archivo}.zip, cuando está listo
            $table->json('file_ids');
            $table->unsignedInteger('files_count')->default(0);
            $table->unsignedBigInteger('size')->nullable();
            $table->boolean('has_password')->default(false);
            $table->text('error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exports');
    }
};
