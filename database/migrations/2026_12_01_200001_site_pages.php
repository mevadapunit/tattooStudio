<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin › Site pages: the public website (pages imported from tattoome.net + the app's public pages),
 * their revisions, redirects from old addresses and the media library (tattoome-next Prisma models
 * SitePage, SitePageRevision, SitePageRedirect, SiteMedia).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('site_pages')) {
            Schema::create('site_pages', function (Blueprint $t) {
                $t->id();
                $t->string('kind', 10)->default('CONTENT'); // CONTENT | APP | PART
                $t->string('path', 191)->unique();
                $t->string('title', 200);
                $t->string('status', 10)->default('PUBLISHED'); // PUBLISHED | HIDDEN
                $t->boolean('locked_path')->default(false);
                $t->json('hero')->nullable();
                $t->json('blocks')->nullable();
                $t->json('fields')->nullable();
                $t->string('seo_title', 200)->nullable();
                $t->string('seo_description', 500)->nullable();
                $t->string('og_image', 1000)->nullable();
                $t->boolean('noindex')->default(false);
                $t->unsignedBigInteger('updated_by_id')->nullable();
                $t->timestamp('created_at', 3)->nullable();
                $t->timestamp('updated_at', 3)->nullable();
                $t->index(['kind', 'status']);
            });
        }
        if (! Schema::hasTable('site_page_revisions')) {
            Schema::create('site_page_revisions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('page_id')->constrained('site_pages')->cascadeOnDelete();
                $t->json('data');
                $t->unsignedBigInteger('created_by_id')->nullable();
                $t->timestamp('created_at', 3)->nullable();
                $t->index(['page_id', 'created_at']);
            });
        }
        if (! Schema::hasTable('site_page_redirects')) {
            Schema::create('site_page_redirects', function (Blueprint $t) {
                $t->id();
                $t->string('from_path', 191)->unique();
                $t->foreignId('page_id')->constrained('site_pages')->cascadeOnDelete();
                $t->timestamp('created_at', 3)->nullable();
            });
        }
        if (! Schema::hasTable('site_media')) {
            Schema::create('site_media', function (Blueprint $t) {
                $t->id();
                $t->string('url', 1000);
                $t->string('kind', 10);
                $t->string('name', 200)->nullable();
                $t->integer('width')->nullable();
                $t->integer('height')->nullable();
                $t->integer('size')->nullable();
                $t->unsignedBigInteger('created_by_id')->nullable();
                $t->timestamp('created_at', 3)->nullable();
                $t->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_media');
        Schema::dropIfExists('site_page_redirects');
        Schema::dropIfExists('site_page_revisions');
        Schema::dropIfExists('site_pages');
    }
};
