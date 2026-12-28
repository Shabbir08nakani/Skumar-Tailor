<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_stage_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 11)->nullable();
            $table->timestamp('last_login_at')->nullable();
        });

        // Give existing orders the history their dates already show.
        $dates = ['received' => 'created_at', 'completed' => 'completed_at', 'delivered' => 'delivered_at', 'cancelled' => 'cancelled_at'];

        foreach (DB::table('orders')->orderBy('id')->get() as $order) {
            foreach ($dates as $status => $column) {
                if ($order->$column) {
                    DB::table('order_stage_changes')->insert([
                        'order_id' => $order->id, 'status' => $status, 'created_at' => $order->$column,
                        'user_id' => $status === 'received' ? $order->created_by : null,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['phone', 'last_login_at']));
        Schema::dropIfExists('order_stage_changes');
    }
};
