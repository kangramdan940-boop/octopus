<?php declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('remember_token');
            $table->timestamp('disabled_at')->nullable()->after('is_active');

            $table->index(['is_active']);
            $table->index(['disabled_at']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['is_active']);
            $table->dropIndex(['disabled_at']);
            $table->dropColumn(['is_active', 'disabled_at']);
        });
    }
};