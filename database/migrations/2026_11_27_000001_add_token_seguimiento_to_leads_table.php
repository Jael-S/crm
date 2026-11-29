<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('token_seguimiento', 64)->nullable()->unique()->after('correo');
        });

        // Generar tokens para leads existentes que tengan correo
        DB::table('leads')->whereNotNull('correo')->whereNull('token_seguimiento')->get()->each(function ($lead) {
            DB::table('leads')->where('id_lead', $lead->id_lead)->update([
                'token_seguimiento' => Str::random(48),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('token_seguimiento');
        });
    }
};
