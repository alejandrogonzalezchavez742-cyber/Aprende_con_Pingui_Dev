<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El icono puede ser un emoji o un logo de Devicon ("devicon:javascript").
     */
    public function up(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            $table->string('icon', 60)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            $table->string('icon', 8)->nullable()->change();
        });
    }
};
