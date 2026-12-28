<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Migration 000009 wrote "Pant"; garments are stored in lower case.
        DB::table('order_items')->whereRaw('BINARY garment = ?', ['Pant'])->update(['garment' => 'pant']);
    }

    public function down(): void {}
};
