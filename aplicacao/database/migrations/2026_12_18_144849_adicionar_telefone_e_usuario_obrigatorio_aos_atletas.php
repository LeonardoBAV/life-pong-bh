<?php

use App\Support\Telefone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('telefone')->nullable()->unique()->after('email');
        });

        $telefonesUsados = [];

        foreach (DB::table('atletas')->whereNull('usuario_id')->orderBy('id')->get() as $atleta) {
            $telefone = Telefone::normalizar($atleta->telefone);
            if ($telefone !== null && (isset($telefonesUsados[$telefone]) || DB::table('users')->where('telefone', $telefone)->exists())) {
                $telefone = null;
            }

            if ($telefone !== null) {
                $telefonesUsados[$telefone] = true;
            }

            $usuarioId = DB::table('users')->insertGetId([
                'name' => $atleta->nome,
                'email' => 'atleta.'.$atleta->id.'@lifepongbh.local',
                'telefone' => $telefone,
                'password' => Hash::make(Str::password(32)),
                'admin' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('atletas')->where('id', $atleta->id)->update([
                'usuario_id' => $usuarioId,
                'telefone' => $telefone ?? $atleta->telefone,
            ]);
        }

        Schema::table('atletas', function (Blueprint $table) {
            $table->dropForeign(['usuario_id']);
        });

        Schema::table('atletas', function (Blueprint $table) {
            $table->unsignedBigInteger('usuario_id')->nullable(false)->change();
            $table->foreign('usuario_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('atletas', function (Blueprint $table) {
            $table->dropForeign(['usuario_id']);
        });

        Schema::table('atletas', function (Blueprint $table) {
            $table->unsignedBigInteger('usuario_id')->nullable()->change();
            $table->foreign('usuario_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['telefone']);
            $table->dropColumn('telefone');
            $table->string('email')->nullable(false)->change();
        });
    }
};
