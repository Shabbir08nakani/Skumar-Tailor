<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('measurement_fields', function (Blueprint $table): void {
            // Choices offered while typing, for style details such as the collar.
            $table->json('suggestions')->nullable();
        });
        Schema::table('measurement_records', function (Blueprint $table): void {
            $table->string('title', 80)->nullable();
        });
        // Invoice terms are longer than 255 characters.
        Schema::table('settings', function (Blueprint $table): void {
            $table->text('value')->change();
        });

        // The shop calls it "pant".
        foreach (DB::table('measurement_fields')->where('category', 'trouser')->get() as $field) {
            $code = preg_replace('/^trouser_/', 'pant_', $field->code);
            DB::table('measurement_fields')->where('id', $field->id)->update(['category' => 'pant', 'code' => $code]);
            DB::table('order_item_measurements')->where('field_code', $field->code)->update(['field_code' => $code]);
        }
        DB::table('order_items')->whereRaw('LOWER(garment) = ?', ['trouser'])->update(['garment' => 'Pant']);
    }

    public function down(): void
    {
        Schema::table('measurement_records', fn (Blueprint $table) => $table->dropColumn('title'));
        Schema::table('measurement_fields', fn (Blueprint $table) => $table->dropColumn('suggestions'));
    }
};
