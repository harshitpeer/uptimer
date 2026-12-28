<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * New workspaces start without groups. Existing ones keep the three that
     * used to be offered to everyone.
     */
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->string('group_name', 40)->nullable()->change();
        });

        DB::table('workspaces')->whereNull('group_names')->update([
            'group_names' => json_encode(['Core API', 'Web & apps', 'Infrastructure']),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('monitors')->whereNull('group_name')->update(['group_name' => 'Web & apps']);

        Schema::table('monitors', function (Blueprint $table) {
            $table->string('group_name', 40)->nullable(false)->change();
        });
    }
};
