<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Footer wie Header: Die Links des Fußbereichs wandern aus web_footer_links in web_menu_items (Menü „footer“). Jede bisherige
 * Spalte (gleiche Überschrift) wird ein oberster Sammelpunkt, ihre Links werden Untereinträge. Danach entfällt web_footer_links.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('web_footer_links')) {
            return;
        }

        $columns = [];

        DB::table('web_footer_links')->orderBy('position')->orderBy('id')->get()
            ->each(function (object $link) use (&$columns): void {
                $columns[$link->heading][] = $link;
            });

        $position = 0;

        foreach ($columns as $heading => $links) {
            $parentId = DB::table('web_menu_items')->insertGetId([
                'area' => 'footer',
                'parent_id' => null,
                'position' => $position++,
                'label' => $heading,
                'route' => null,
                'fragment' => null,
                'url' => null,
                'hidden_if' => null,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach (array_values($links) as $childPosition => $link) {
                DB::table('web_menu_items')->insert([
                    'area' => 'footer',
                    'parent_id' => $parentId,
                    'position' => $childPosition,
                    'label' => $link->label,
                    'route' => null,
                    'fragment' => null,
                    'url' => $link->url,
                    'hidden_if' => null,
                    'active' => (bool) $link->active,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::drop('web_footer_links');
    }

    public function down(): void
    {
        Schema::create('web_footer_links', function (Blueprint $table): void {
            $table->id();
            $table->string('heading', 120);
            $table->string('label', 120);
            $table->string('url', 500);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        $tops = DB::table('web_menu_items')->where('area', 'footer')->whereNull('parent_id')->orderBy('position')->get();

        foreach ($tops as $top) {
            foreach (DB::table('web_menu_items')->where('parent_id', $top->id)->orderBy('position')->get() as $link) {
                DB::table('web_footer_links')->insert([
                    'heading' => $top->label,
                    'label' => $link->label,
                    'url' => (string) $link->url,
                    'position' => $link->position,
                    'active' => $link->active,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('web_menu_items')->where('area', 'footer')->delete();
    }
};
