<?php

use App\Support\PortalNavigation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Web Controll: Menüeinträge des Kopfbereichs (Zeile 2) je Bereich, als Baum mit zwei Ebenen. Ein Eintrag zeigt auf eine
 * Seite des Katalogs (route, optional fragment), auf eine externe Adresse (url) oder ist nur ein Sammelpunkt (keines von
 * beiden). Berechtigung und Routenmuster einer Seite kommen weiterhin aus dem Katalog (PortalNavigation), nicht aus der
 * Datenbank. hidden_if ist die Berechtigung, bei der ein Sammelpunkt entfällt (z. B. Profil für Schulkonten).
 *
 * Startinhalt: die Menüs des Katalogs zum Zeitpunkt dieser Migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_menu_items', function (Blueprint $table): void {
            $table->id();
            $table->string('area', 60)->index();
            $table->foreignId('parent_id')->nullable()->constrained('web_menu_items')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->string('label', 120);
            $table->string('route', 190)->nullable();
            $table->string('fragment', 120)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('hidden_if', 120)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        foreach (PortalNavigation::catalog() as $area => $definition) {
            $this->seed($definition['pages'], $area, null);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('web_menu_items');
    }

    /** @param  list<array<string, mixed>>  $pages */
    private function seed(array $pages, string $area, ?int $parentId): void
    {
        foreach (array_values($pages) as $position => $page) {
            $group = (bool) ($page['group'] ?? false);

            $id = DB::table('web_menu_items')->insertGetId([
                'area' => $area,
                'parent_id' => $parentId,
                'position' => $position,
                'label' => $page['label'],
                'route' => $group ? null : ($page['route'] ?? null),
                'fragment' => $group ? null : ($page['fragment'] ?? null),
                'url' => null,
                'hidden_if' => $group ? ($page['unless'] ?? null) : null,
                'active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (! empty($page['children'])) {
                $this->seed($page['children'], $area, $id);
            }
        }
    }
};
