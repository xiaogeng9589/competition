<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Older installations kept the recipient on notifications itself.
        // The current sender stores one notification for many recipients.
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });

        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained('notifications')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->unique(['notification_id', 'user_id']);
            $table->index(['user_id', 'is_read']);
        });

        DB::table('notifications')->whereNotNull('user_id')->orderBy('id')->chunkById(500, function ($notifications) {
            DB::table('user_notifications')->insert($notifications->map(fn ($notification) => [
                'notification_id' => $notification->id,
                'user_id' => $notification->user_id,
                'is_read' => $notification->is_read,
                'created_at' => $notification->created_at,
                'updated_at' => $notification->updated_at,
            ])->all());
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
    }
};
