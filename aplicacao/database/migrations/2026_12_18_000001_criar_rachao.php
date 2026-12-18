<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('admin')->default(false);
        });

        Schema::create('atletas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nome');
            $table->string('apelido')->nullable();
            $table->string('telefone')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('rachoes', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('dia_semana')->default('sexta');
            $table->unsignedTinyInteger('ranking_validade_meses')->default(4);
            $table->unsignedTinyInteger('ranking_melhores')->default(8);
            $table->timestamps();
        });

        Schema::create('tabelas_pontos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rachao_id')->constrained('rachoes')->cascadeOnDelete();
            $table->string('categoria');
            $table->unsignedSmallInteger('campeao');
            $table->unsignedSmallInteger('vice');
            $table->unsignedSmallInteger('semi');
            $table->unsignedSmallInteger('quartas');
            $table->unsignedSmallInteger('oitavas');
            $table->unsignedSmallInteger('grupos');
            $table->timestamps();
            $table->unique(['rachao_id', 'categoria']);
        });

        Schema::create('edicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rachao_id')->constrained('rachoes')->cascadeOnDelete();
            $table->unsignedInteger('numero');
            $table->date('data');
            $table->unsignedInteger('max_jogadores');
            $table->string('modelo_grupos');
            $table->string('categoria')->nullable();
            $table->string('status');
            $table->string('local')->nullable();
            $table->text('observacao')->nullable();
            $table->timestamps();
            $table->unique(['rachao_id', 'numero']);
            $table->unique(['rachao_id', 'data']);
        });

        Schema::create('inscricoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edicao_id')->constrained('edicoes')->cascadeOnDelete();
            $table->foreignId('atleta_id')->constrained('atletas')->cascadeOnDelete();
            $table->string('status');
            $table->timestamps();
            $table->unique(['edicao_id', 'atleta_id']);
        });

        Schema::create('grupos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edicao_id')->constrained('edicoes')->cascadeOnDelete();
            $table->string('letra', 2);
            $table->timestamps();
            $table->unique(['edicao_id', 'letra']);
        });

        Schema::create('grupo_atletas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grupo_id')->constrained('grupos')->cascadeOnDelete();
            $table->foreignId('atleta_id')->constrained('atletas')->cascadeOnDelete();
            $table->unsignedTinyInteger('posicao')->nullable();
            $table->unsignedTinyInteger('pote')->nullable();
            $table->unsignedSmallInteger('posicao_ranking')->nullable();
            $table->unsignedInteger('desempate_sorteio');
            $table->timestamps();
            $table->unique(['grupo_id', 'atleta_id']);
        });

        Schema::create('partidas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edicao_id')->constrained('edicoes')->cascadeOnDelete();
            $table->string('fase');
            $table->foreignId('grupo_id')->nullable()->constrained('grupos')->cascadeOnDelete();
            $table->unsignedTinyInteger('rodada')->nullable();
            $table->unsignedTinyInteger('slot')->nullable();
            $table->foreignId('atleta_a_id')->nullable()->constrained('atletas')->nullOnDelete();
            $table->foreignId('atleta_b_id')->nullable()->constrained('atletas')->nullOnDelete();
            $table->foreignId('vencedor_id')->nullable()->constrained('atletas')->nullOnDelete();
            $table->string('status');
            $table->unsignedBigInteger('partida_origem_a_id')->nullable();
            $table->unsignedBigInteger('partida_origem_b_id')->nullable();
            $table->string('mesa')->nullable();
            $table->foreignId('sumula_usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sumula_em')->nullable();
            $table->timestamps();
        });

        Schema::table('partidas', function (Blueprint $table) {
            $table->foreign('partida_origem_a_id')->references('id')->on('partidas')->nullOnDelete();
            $table->foreign('partida_origem_b_id')->references('id')->on('partidas')->nullOnDelete();
        });

        Schema::create('set_placares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partida_id')->constrained('partidas')->cascadeOnDelete();
            $table->unsignedTinyInteger('numero');
            $table->unsignedSmallInteger('pontos_a');
            $table->unsignedSmallInteger('pontos_b');
            $table->timestamps();
            $table->unique(['partida_id', 'numero']);
        });

        Schema::create('pontuacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('edicao_id')->constrained('edicoes')->cascadeOnDelete();
            $table->foreignId('atleta_id')->constrained('atletas')->cascadeOnDelete();
            $table->date('data');
            $table->string('colocacao');
            $table->string('categoria');
            $table->unsignedSmallInteger('pontos');
            $table->timestamps();
            $table->unique(['edicao_id', 'atleta_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pontuacoes');
        Schema::dropIfExists('set_placares');
        Schema::dropIfExists('partidas');
        Schema::dropIfExists('grupo_atletas');
        Schema::dropIfExists('grupos');
        Schema::dropIfExists('inscricoes');
        Schema::dropIfExists('edicoes');
        Schema::dropIfExists('tabelas_pontos');
        Schema::dropIfExists('rachoes');
        Schema::dropIfExists('atletas');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('admin');
        });
    }
};
