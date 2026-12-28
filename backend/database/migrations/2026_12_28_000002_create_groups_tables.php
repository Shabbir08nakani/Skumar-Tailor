<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('groups', function (Blueprint $table): void {
            $table->id();
            $table->string('group_id', 20)->nullable()->unique();
            $table->string('name')->index();
            $table->string('code', 30)->unique();
            $table->text('description')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('contact_number', 10)->nullable();
            $table->string('address', 500)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('deactivated_at')->nullable();
            $table->foreignId('deactivated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('customer_group', function (Blueprint $table): void {
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('group_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->primary(['customer_id', 'group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_group');
        Schema::dropIfExists('groups');
    }
};
