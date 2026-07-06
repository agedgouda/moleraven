<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planets', function (Blueprint $table) {
            $table->string('name_override')->nullable()->after('hex');
            $table->string('uwp_override')->nullable()->after('name_override');
            $table->string('allegiance_override')->nullable()->after('uwp_override');
            $table->string('zone_override')->nullable()->after('allegiance_override');
            $table->string('stars_override')->nullable()->after('zone_override');
            $table->string('bases_override')->nullable()->after('stars_override');
            $table->string('remarks_override')->nullable()->after('bases_override');
            $table->string('pbg_override')->nullable()->after('remarks_override');
        });
    }

    public function down(): void
    {
        Schema::table('planets', function (Blueprint $table) {
            $table->dropColumn([
                'name_override', 'uwp_override', 'allegiance_override',
                'zone_override', 'stars_override', 'bases_override',
                'remarks_override', 'pbg_override',
            ]);
        });
    }
};
