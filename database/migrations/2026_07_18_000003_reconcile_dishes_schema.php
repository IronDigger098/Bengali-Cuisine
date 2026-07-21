<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The live database predates the current codebase: it lacks slug,
 * ingredients, steps, prep/cook times, servings and difficulty.
 * This migration adds whatever is missing (nullable, non-destructive)
 * and backfills unique slugs so slug-based routing works.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dishes', function (Blueprint $table) {
            if (! Schema::hasColumn('dishes', 'slug')) {
                $table->string('slug')->nullable()->after('name');
            }
            if (! Schema::hasColumn('dishes', 'ingredients')) {
                $table->text('ingredients')->nullable()->after('description');
            }
            if (! Schema::hasColumn('dishes', 'steps')) {
                $table->text('steps')->nullable()->after('spices');
            }
            if (! Schema::hasColumn('dishes', 'prep_time_minutes')) {
                $table->unsignedSmallInteger('prep_time_minutes')->nullable();
            }
            if (! Schema::hasColumn('dishes', 'cook_time_minutes')) {
                $table->unsignedSmallInteger('cook_time_minutes')->nullable();
            }
            if (! Schema::hasColumn('dishes', 'servings')) {
                $table->unsignedSmallInteger('servings')->nullable();
            }
            if (! Schema::hasColumn('dishes', 'difficulty')) {
                $table->string('difficulty', 20)->nullable();
            }
        });

        // Backfill unique slugs for existing rows.
        $taken = [];
        foreach (DB::table('dishes')->whereNull('slug')->orderBy('id')->get() as $dish) {
            $base = Str::slug($dish->name) ?: 'dish-'.$dish->id;
            $slug = $base;
            $i = 1;
            while (in_array($slug, $taken, true)
                || DB::table('dishes')->where('slug', $slug)->exists()) {
                $slug = $base.'-'.++$i;
            }
            $taken[] = $slug;
            DB::table('dishes')->where('id', $dish->id)->update(['slug' => $slug]);
        }

        // Unique index (add only if missing).
        $hasIndex = collect(DB::select("SHOW INDEX FROM dishes WHERE Key_name = 'dishes_slug_unique'"))->isNotEmpty();
        if (! $hasIndex) {
            Schema::table('dishes', function (Blueprint $table) {
                $table->unique('slug');
            });
        }
    }

    public function down(): void
    {
        // Non-destructive by design: added columns are left in place.
    }
};
