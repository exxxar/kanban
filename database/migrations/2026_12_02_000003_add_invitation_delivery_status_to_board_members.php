<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('board_members', function (Blueprint $table) {
            $table->string('invitation_status', 20)->default('pending')->after('permissions');
            $table->timestamp('invited_at')->nullable()->after('invitation_status');
            $table->text('invitation_error')->nullable()->after('invited_at');
        });
    }

    public function down(): void
    {
        Schema::table('board_members', function (Blueprint $table) {
            $table->dropColumn(['invitation_status', 'invited_at', 'invitation_error']);
        });
    }
};
