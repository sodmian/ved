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
        Schema::create('chat_pinned_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('message_id')
                ->comment('Идентификатор сообщения');
            $table->integer('user_id')
                ->comment('Идентификатор пользователя');

            $table->foreign('message_id')
                ->on('chat_messages')
                ->references('id');

            $table->foreign('user_id')
                ->on('veda_users')
                ->references('f_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_pinned_messages');
    }
};
