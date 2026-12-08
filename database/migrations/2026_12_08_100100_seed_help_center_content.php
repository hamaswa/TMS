<?php

use Database\Seeders\HelpContentSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Puts the first help questions on live servers, where seeders are not run.
    public function up(): void
    {
        (new HelpContentSeeder)->run();
    }

    public function down(): void
    {
        // The tables' own migration removes the content.
    }
};
