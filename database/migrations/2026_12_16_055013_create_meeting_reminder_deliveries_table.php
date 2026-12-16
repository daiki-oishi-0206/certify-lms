
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meeting_reminder_deliveries', function (Blueprint $table) {
            $table->id();

            $table->foreignUlid('meeting_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignUlid('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('window', 32);

            $table->timestamps();

            // 同じ面談・受信者・通知タイミングの重複登録を防止
            $table->unique(
                ['meeting_id', 'user_id', 'window'],
                'meeting_reminder_deliveries_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_reminder_deliveries');
    }
};
