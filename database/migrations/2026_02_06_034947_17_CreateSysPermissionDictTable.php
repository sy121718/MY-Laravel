<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_permission_dict', function (Blueprint $table) {
            $table->id();
            $table->string('perm_name', 50);
            $table->string('perm_code', 100);
            $table->bigInteger('parent_id')->unsigned()->nullable()->default(0);
            $table->string('api_path', 100);
            $table->string('http_method', 10);
            $table->string('controller_method', 100);
            $table->tinyInteger('is_public')->default(0);
            $table->integer('rate_limit')->nullable()->default(0);
            $table->integer('route_priority')->nullable()->default(0);
            $table->string('remark', 200)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->bigInteger('create_by')->unsigned();
            $table->dateTime('create_time', 3);
            $table->bigInteger('update_by')->unsigned()->nullable();
            $table->dateTime('update_time', 3)->nullable();
            $table->unique('perm_code', 'uk_perm_code');
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_permission_dict');
    }
};
