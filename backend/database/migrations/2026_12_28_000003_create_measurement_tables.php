<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('measurement_fields', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 40);
            $table->string('code', 60)->unique();
            $table->string('label', 80);
            $table->string('data_type', 10);
            $table->string('unit', 20)->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('measurement_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('measured_on')->index();
            $table->text('notes')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('measurement_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('measurement_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('measurement_field_id')->constrained()->restrictOnDelete();
            $table->string('value');
            $table->unique(['measurement_record_id', 'measurement_field_id'], 'measurement_value_unique');
        });

        // What a record looked like before each change.
        Schema::create('measurement_record_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('measurement_record_id')->constrained()->cascadeOnDelete();
            $table->json('snapshot');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measurement_record_versions');
        Schema::dropIfExists('measurement_values');
        Schema::dropIfExists('measurement_records');
        Schema::dropIfExists('measurement_fields');
    }
};
