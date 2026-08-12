<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('customer'); // super_admin, manager, employee, customer
            $table->string('phone')->nullable()->unique();
            $table->boolean('is_blocked')->default(false);
            $table->integer('loyalty_points')->default(0);
            $table->foreignId('wash_center_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['wash_center_id']);
            $table->dropColumn(['role', 'phone', 'is_blocked', 'loyalty_points', 'wash_center_id']);
        });
    }
};
