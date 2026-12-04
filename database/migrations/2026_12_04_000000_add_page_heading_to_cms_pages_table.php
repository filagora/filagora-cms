<?php

declare(strict_types=1);

use Filagora\Core\Support\Tables;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * A page's title becomes its label, used by editors, and an optional heading holds what the page
 * shows as its main heading. Where the column is added, each page's heading starts as its title, so
 * no page's heading changes. A site that already has the column is adopted, not migrated, and keeps
 * what it has.
 */
return new class extends Migration
{
    public function up(): void
    {
        $table = Tables::name('cms_pages');

        if (Schema::hasColumn($table, 'page_heading')) {
            return;
        }

        Schema::table($table, function (Blueprint $table): void {
            $table->string('page_heading')->nullable();
        });

        DB::table($table)->whereNull('page_heading')->update(['page_heading' => DB::raw('title')]);
    }

    public function down(): void
    {
        $table = Tables::name('cms_pages');

        if (Schema::hasColumn($table, 'page_heading')) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropColumn('page_heading');
            });
        }
    }
};
