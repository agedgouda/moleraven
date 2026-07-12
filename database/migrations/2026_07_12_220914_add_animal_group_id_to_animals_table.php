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
        Schema::table('animals', function (Blueprint $table) {
            $table->foreignId('animal_group_id')->nullable()->after('parent_animal_id')->constrained('animal_groups')->nullOnDelete();
        });

        $now = now();
        $parents = DB::table('animals')
            ->whereNotNull('parent_animal_id')
            ->select('parent_animal_id')
            ->distinct()
            ->pluck('parent_animal_id');

        $groupNumber = 0;

        foreach ($parents as $parentId) {
            $parent = DB::table('animals')->where('id', $parentId)->first(['id', 'name']);

            if (! $parent) {
                continue;
            }

            $groupNumber++;
            $groupName = $groupNumber === 1 ? 'Unnamed Group' : "Unnamed Group {$groupNumber}";

            $groupId = DB::table('animal_groups')->insertGetId([
                'name' => $groupName,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('animals')
                ->where('id', $parent->id)
                ->orWhere('parent_animal_id', $parent->id)
                ->update(['animal_group_id' => $groupId]);
        }

        Schema::table('animals', function (Blueprint $table) {
            $table->dropForeign(['parent_animal_id']);
            $table->dropColumn('parent_animal_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('animals', function (Blueprint $table) {
            $table->foreignId('parent_animal_id')->nullable()->after('native_planet_id')->constrained('animals')->nullOnDelete();
        });

        $groups = DB::table('animal_groups')->get(['id']);

        foreach ($groups as $group) {
            $members = DB::table('animals')->where('animal_group_id', $group->id)->orderBy('id')->get(['id']);

            if ($members->count() < 2) {
                continue;
            }

            $parentId = $members->first()->id;

            DB::table('animals')
                ->whereIn('id', $members->skip(1)->pluck('id'))
                ->update(['parent_animal_id' => $parentId]);
        }

        Schema::table('animals', function (Blueprint $table) {
            $table->dropForeign(['animal_group_id']);
            $table->dropColumn('animal_group_id');
        });
    }
};
