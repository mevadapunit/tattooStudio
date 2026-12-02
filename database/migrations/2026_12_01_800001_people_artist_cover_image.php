<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permanent profile cover photo (tattoome-next "cover" file kind). File name in storage/app/public/CoverImage.
 * users.banner_image keeps holding the tattoo license, as in the legacy app.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('artist_data', 'cover_image')) {
            return;
        }
        Schema::table('artist_data', function (Blueprint $table): void {
            $table->string('cover_image')->nullable()->after('shop_logo');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('artist_data', 'cover_image')) {
            Schema::table('artist_data', fn (Blueprint $table) => $table->dropColumn('cover_image'));
        }
    }
};
