<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Room for a landline: 0, STD code and number.
        Schema::table('groups', function (Blueprint $table): void {
            $table->string('contact_number', 11)->nullable()->change();
        });
    }

    public function down(): void
    {
        // The column stays wide, so no saved landline is cut short.
    }
};
