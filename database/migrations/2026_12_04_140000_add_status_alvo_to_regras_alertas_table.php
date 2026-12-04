<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('regras_alertas', function (Blueprint $table) {
            $table->json('status_alvo')->nullable()->after('gatilho');
        });
    }

    public function down(): void
    {
        Schema::table('regras_alertas', function (Blueprint $table) {
            $table->dropColumn('status_alvo');
        });
    }
};
