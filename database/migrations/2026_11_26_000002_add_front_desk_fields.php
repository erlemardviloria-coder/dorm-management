<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::table('rooms', fn (Blueprint $table) => $table->foreignId('building_id')->nullable()->constrained()->restrictOnDelete());
        Schema::table('tenants', fn (Blueprint $table) => $table->string('email')->nullable()->unique());
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_clerk')->default(false));
        Schema::table('stays', fn (Blueprint $table) => $table->string('plan')->default('standard'));
    }

    public function down(): void
    {
        Schema::table('stays', fn (Blueprint $table) => $table->dropColumn('plan'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_clerk'));
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn('email');
        });
        Schema::table('rooms', fn (Blueprint $table) => $table->dropConstrainedForeignId('building_id'));
        Schema::dropIfExists('buildings');
    }
};
