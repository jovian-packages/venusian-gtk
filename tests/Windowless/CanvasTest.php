<?php

declare(strict_types=1);

use Jovian\Toolkits\GTK\UI\GtkCanvas;
use Surface\Contracts\Toolkits\UI\TKCanvas;
use Surface\NutsAndBolts\FormatSpec;

/*
| The canvas on real GTK windows that are never shown, with the helpers of MenuBarTest.php. A widget has no size in a
| window that is not shown, so what needs one (its pixel size, its scale, the frame it shows, its size mail) is in
| tests/Integration/CanvasTest.php.
*/
afterEach(function (): void {
    foreach ($this->opened ?? [] as $window) {
        if ($window->isOpen()) {
            $window->close();
        }
    }
    turnGtk();
});

it('is made by the driver when a group asks for a canvas', function (): void {
    $menus = quietMenus();
    $this->opened[] = $window = quietWindow($menus);
    $canvas = $window->column('m')->canvas('draw');

    expect($canvas)->toBeInstanceOf(GtkCanvas::class)
        ->and($canvas)->toBeInstanceOf(TKCanvas::class)
        ->and($canvas->name())->toBe('draw');
});

it('hands an engine the one format GTK takes, premultiplied BGRA, and lends nothing', function (): void {
    $menus = quietMenus();
    $this->opened[] = $window = quietWindow($menus);
    $surface = $window->column('m')->canvas('draw')->surface();

    expect($surface->formats())->toEqual([FormatSpec::bgra8Premultiplied()])
        ->and($surface->lends())->toBe([]);
});
