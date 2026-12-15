<?php

declare(strict_types=1);

use Filagora\Core\Support\Tables;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A page can carry a layout choice for the site to draw: empty means the layout its address and
 * template give it, `framed` the standard framed page. The column is added only when it is missing,
 * so a site that already has it is adopted, not migrated.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = Tables::name('cms_pages');

        if (! Schema::hasColumn($table, 'layout_style')) {
            Schema::table($table, function (Blueprint $table): void {
                $table->string('layout_style')->nullable();
            });
        }
    }

    public function down(): void
    {
        $table = Tables::name('cms_pages');

        if (Schema::hasColumn($table, 'layout_style')) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn('layout_style');
            });
        }
    }
};
