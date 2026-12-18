<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // O nome vem da tabela users (preenchido pela senha única no primeiro login).
        Schema::table('acessos', function (Blueprint $table) {
            $table->dropColumn('nome');
        });
    }

    public function down(): void
    {
        Schema::table('acessos', function (Blueprint $table) {
            $table->string('nome')->nullable()->after('codpes');
        });
    }
};
