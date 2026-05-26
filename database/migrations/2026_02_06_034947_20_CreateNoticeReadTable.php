<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notice_read', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('notice_id')->unsigned();
            $table->bigInteger('user_id')->unsigned();
            $table->dateTime('read_time', 3);
        });
    }

    public function down(): void
    {
    Schema::dropIfExists('notice_read');
    }
};
