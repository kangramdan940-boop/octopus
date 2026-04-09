<?php declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug');
            $table->foreignId('parent_id')->nullable()->constrained('menus')->nullOnDelete();
            $table->string('route');
            $table->string('icon')->nullable();
            $table->integer('order')->nullable();
            $table->timestamps();

            $table->unique(['slug']);
            $table->index(['parent_id']);
            $table->index(['order']);
        });

        Schema::create('menu_permissions', function (Blueprint $table): void {
            $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['menu_id', 'permission_id']);
            $table->index(['permission_id', 'menu_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_permissions');
        Schema::dropIfExists('menus');
    }
};