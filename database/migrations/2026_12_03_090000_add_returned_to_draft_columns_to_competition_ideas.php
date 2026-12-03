<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competition_ideas', function (Blueprint $table) {
            $table->text('returned_to_draft_reason')->nullable()->after('reopened_by');
        });
    }

    public function down(): void
    {
        Schema::table('competition_ideas', function (Blueprint $table) {
            $table->dropColumn('returned_to_draft_reason');
        });
    }
};
