<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('links', function (Blueprint $table) {
            // A web address may be up to 2048 characters, more than the old 255.
            $table->text('og_image')->nullable()->change();

            // "title" stays the owner's private label; visitors only ever see this one.
            $table->string('seo_title')->nullable()->after('title');
            $table->boolean('has_public_page')->default(false)->after('og_image');
            $table->text('page_summary')->nullable()->after('has_public_page');
            $table->json('questions')->nullable()->after('page_summary');
        });
    }

    /** og_image stays a text column, because shortening it could cut off addresses. */
    public function down(): void
    {
        Schema::table('links', function (Blueprint $table) {
            $table->dropColumn(['seo_title', 'has_public_page', 'page_summary', 'questions']);
        });
    }
};
