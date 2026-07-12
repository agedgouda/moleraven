<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('organization_bases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('planet_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_headquarters')->default(false);
            $table->string('headquarters_type')->nullable();
            $table->timestamps();
        });

        $now = now();
        $existingBases = DB::table('organizations')
            ->whereNotNull('base_of_operations_planet_id')
            ->get(['id', 'base_of_operations_planet_id']);

        foreach ($existingBases as $organization) {
            DB::table('organization_bases')->insert([
                'organization_id' => $organization->id,
                'planet_id' => $organization->base_of_operations_planet_id,
                'is_headquarters' => false,
                'headquarters_type' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropForeign(['base_of_operations_planet_id']);
            $table->dropColumn('base_of_operations_planet_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->foreignId('base_of_operations_planet_id')->nullable()->constrained('planets')->nullOnDelete();
        });

        foreach (DB::table('organization_bases')->orderBy('id')->get() as $base) {
            DB::table('organizations')
                ->where('id', $base->organization_id)
                ->whereNull('base_of_operations_planet_id')
                ->update(['base_of_operations_planet_id' => $base->planet_id]);
        }

        Schema::dropIfExists('organization_bases');
    }
};
