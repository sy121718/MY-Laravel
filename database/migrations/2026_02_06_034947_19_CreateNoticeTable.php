<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notice', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->longText('content')->nullable();
            $table->tinyInteger('notice_type')->default(1);
            $table->tinyInteger('is_top')->nullable()->default(0);
            $table->tinyInteger('is_popup')->nullable()->default(0);
            $table->dateTime('publish_time', 3)->nullable();
            $table->dateTime('expire_time', 3)->nullable();
            $table->integer('read_count')->nullable()->default(0);
            $table->tinyInteger('status')->nullable()->default(0);
            $table->bigInteger('create_by')->unsigned();
            $table->dateTime('create_time', 3);
            $table->bigInteger('update_by')->unsigned()->nullable();
            $table->dateTime('update_time', 3)->nullable();
            $table->dateTime('deleted_at', 3)->nullable();
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('notice');
    }
};
