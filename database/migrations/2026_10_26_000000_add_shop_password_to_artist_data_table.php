<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Studio Admin (artist's receptionist) login: the artist sets this password,
     * the studio admin signs in with shop_email + shop_password. Stored hashed.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('artist_data', 'shop_password')) {
            Schema::table('artist_data', function (Blueprint $table) {
                $table->string('shop_password')->nullable()->after('shop_email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('artist_data', 'shop_password')) {
            Schema::table('artist_data', function (Blueprint $table) {
                $table->dropColumn('shop_password');
            });
        }
    }
};
