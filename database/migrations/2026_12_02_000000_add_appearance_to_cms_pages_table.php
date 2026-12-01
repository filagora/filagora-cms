<?php

declare(strict_types=1);

use Filagora\Core\Support\Tables;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A page can carry two optional appearance choices for the site to draw: a background and a border
 * style. Empty means the site's normal look. Each column is added only when it is missing, so a
 * site that already has one is adopted, not migrated.
 */
return new class extends Migration
{
    private const COLUMNS = ['background_style', 'border_style'];

    public function up(): void
    {
        $table = Tables::name('cms_pages');

        foreach (self::COLUMNS as $column) {
            if (! Schema::hasColumn($table, $column)) {
                Schema::table($table, function (Blueprint $table) use ($column): void {
                    $table->string($column)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        $table = Tables::name('cms_pages');

        foreach (self::COLUMNS as $column) {
            if (Schema::hasColumn($table, $column)) {
                Schema::table($table, function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
