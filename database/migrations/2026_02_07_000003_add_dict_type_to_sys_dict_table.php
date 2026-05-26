<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sys_dict', function (Blueprint $table) {
            // 在 dict_code 之后添加 dict_type 字段
            $table->string('dict_type', 50)->nullable()->after('dict_code')->default('default')->comment('字典类型: user/order/system等');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sys_dict', function (Blueprint $table) {
            $table->dropColumn('dict_type');
        });
    }
};
