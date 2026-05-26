<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_menus', function (Blueprint $table) {
            $table->id();
            $table->string('menu_code', 50);
            $table->string('menu_name', 50)->nullable();
            $table->bigInteger('parent_id')->nullable()->default(0);
            $table->tinyInteger('type')->nullable();
            $table->string('title', 50)->nullable();
            $table->string('path', 100)->nullable();
            $table->string('component', 100)->nullable();
            $table->string('external_url', 300)->nullable();
            $table->string('icon', 50)->nullable();
            $table->tinyInteger('status')->nullable()->default(1);
            $table->tinyInteger('is_hidden')->nullable()->default(0);
            $table->tinyInteger('is_public')->default(0);
            $table->integer('sort_order')->nullable()->default(0);
            $table->bigInteger('create_by')->nullable();
            $table->dateTime('create_time', 3)->nullable();
            $table->bigInteger('update_by')->nullable();
            $table->dateTime('update_time', 3)->nullable();
            $table->dateTime('deleted_at', 3)->nullable();
            $table->unique('menu_code', 'uk_menu_code');
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_menus');
    }
};
