<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'column_id')) {
                $table->foreignId('column_id')->nullable()->after('board_id')->constrained('columns')->nullOnDelete();
            }
            if (!Schema::hasColumn('clients', 'position')) {
                $table->unsignedInteger('position')->default(0)->after('column_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (Schema::hasColumn('clients', 'column_id')) {
                $table->dropForeign(['column_id']);
                $table->dropColumn('column_id');
            }
            if (Schema::hasColumn('clients', 'position')) $table->dropColumn('position');
        });
    }
};
