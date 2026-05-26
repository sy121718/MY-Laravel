<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_role', function (Blueprint $table) {
            $table->id();
            $table->string('role_name', 50);
            $table->string('role_code', 50);
            $table->string('role_type', 20)->default(1);
            $table->tinyInteger('data_scope')->nullable()->default(1);
            $table->integer('sort_order')->nullable()->default(0);
            $table->tinyInteger('status')->default(1);
            $table->string('remark', 200)->nullable();
            $table->bigInteger('create_by')->unsigned();
            $table->dateTime('create_time', 3);
            $table->bigInteger('update_by')->unsigned()->nullable();
            $table->dateTime('update_time', 3)->nullable();
            $table->dateTime('deleted_at', 3)->nullable();
            $table->unique('role_code', 'uk_role_code');
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('sys_role');
    }
};
