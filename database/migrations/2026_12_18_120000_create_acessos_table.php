<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Números USP autorizados a entrar (todos com acesso total). Não se apagam: bloqueiam-se.
        // Os de SENHAUNICA_ADMINS no .env entram sempre, estejam aqui ou não.
        Schema::create('acessos', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('codpes')->unique();
            $table->string('nome')->nullable();
            $table->boolean('bloqueado')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // quem autorizou
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acessos');
    }
};
