<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notice_target', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('notice_id')->unsigned();
            $table->tinyInteger('target_type');
            $table->bigInteger('target_id')->unsigned()->nullable();
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('notice_target');
    }
};
