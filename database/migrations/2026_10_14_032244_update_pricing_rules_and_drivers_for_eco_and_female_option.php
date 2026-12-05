<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Alterar pricing_rules
        Schema::table('pricing_rules', function (Blueprint $table) {
            $table->string('category', 60)->change();
            $table->string('name', 80)->default('Eco Elétrico')->after('category');
            $table->string('description', 200)->default('Veículo 100% Elétrico silencioso')->after('name');
            $table->string('icon_type', 40)->default('electric')->after('description');
            $table->string('propulsion_type', 30)->default('electric')->after('icon_type'); // electric, hybrid, both
            $table->boolean('requires_female_driver')->default(false)->after('propulsion_type');
        });

        // Adicionar campos em drivers
        Schema::table('drivers', function (Blueprint $table) {
            $table->string('category', 60)->change();
            $table->string('gender', 20)->default('female')->after('user_id'); // female, male, other
            $table->string('propulsion_type', 30)->default('electric')->after('category'); // electric, hybrid, combustion
        });

        // Alterar coluna category em rides também
        Schema::table('rides', function (Blueprint $table) {
            $table->string('category', 60)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pricing_rules', function (Blueprint $table) {
            $table->dropColumn(['name', 'description', 'icon_type', 'propulsion_type', 'requires_female_driver']);
        });

        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn(['gender', 'propulsion_type']);
        });
    }
};
