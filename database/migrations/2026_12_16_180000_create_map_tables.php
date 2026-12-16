<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Uma ficha do catálogo (uma catalogada). Os campos do XML ficam em "metadados";
        // as demais colunas são cópias para busca e ordenação ou dados só do portal.
        Schema::create('registros', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique(); // codigo_MAP
            $table->string('nome');
            $table->string('perfil')->nullable()->index();
            $table->string('tipo_documento')->nullable()->index();
            $table->string('arquivo_guarda')->nullable();
            $table->unsignedSmallInteger('ano')->nullable()->index();
            $table->json('metadados');
            $table->json('extras')->nullable(); // pares <n>/<v> fora do padrão
            $table->text('chamada')->nullable(); // frase exibida no mosaico do portal
            $table->text('referencia')->nullable(); // referência bibliográfica do documento
            $table->boolean('publicado')->default(false)->index();
            $table->longText('busca')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // Hiperedição: XML do eDictor (camadas por palavra). Uma ficha pode ter várias.
        Schema::create('edicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registro_id')->constrained()->cascadeOnDelete();
            $table->string('titulo');
            $table->text('creditos')->nullable();
            $table->unsignedInteger('ordem')->default(1);
            $table->boolean('publicada')->default(true);
            $table->longText('xml');
            $table->unsignedInteger('palavras')->default(0);
            $table->unsignedInteger('paginas')->default(0);
            $table->json('camadas')->nullable();
            $table->string('url_antiga')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('arquivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registro_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('edicao_id')->nullable()->constrained('edicoes')->nullOnDelete();
            $table->string('tipo', 20)->index(); // capa, facsimile, documento
            $table->unsignedInteger('pagina')->nullable(); // página do fac-símile
            $table->string('pasta')->nullable()->index(); // biblioteca geral
            $table->string('nome');
            $table->string('caminho');
            $table->string('mime', 150);
            $table->unsignedBigInteger('tamanho');
            $table->string('legenda')->nullable();
            $table->string('url_antiga')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('paginas', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('titulo');
            $table->longText('conteudo')->nullable();
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('no_menu')->default(false);
            $table->string('url_antiga')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Estado anterior a cada alteração, para consultar e desfazer
        Schema::create('versoes', function (Blueprint $table) {
            $table->id();
            $table->morphs('versionavel');
            $table->longText('dados');
            $table->string('motivo')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versoes');
        Schema::dropIfExists('paginas');
        Schema::dropIfExists('arquivos');
        Schema::dropIfExists('edicoes');
        Schema::dropIfExists('registros');
    }
};
