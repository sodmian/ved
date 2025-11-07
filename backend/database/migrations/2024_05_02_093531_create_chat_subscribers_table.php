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
        Schema::create('chat_subscribers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('room_id')
                ->comment('Идентификатор комнаты');
            $table->integer('user_id')
                ->comment('Идентификатор пользователя');
            $table->timestamp('visited_at', 3)
                ->comment('Дата и время последнего посещения комнаты пользователем');

            $table->foreign('room_id')
                ->on('chat_rooms')
                ->references('id')
                ->cascadeOnDelete();

            $table->foreign('user_id')
                ->on('veda_users')
                ->references('f_id')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_subscribers');
    }
};
