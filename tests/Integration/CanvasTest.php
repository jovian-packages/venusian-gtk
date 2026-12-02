<?php

declare(strict_types=1);

use Surface\Contracts\Engines\EngineException;
use Surface\Contracts\Engines\Frame;
use Surface\Contracts\Engines\FrameOutcome;
use Surface\Contracts\Toolkits\Mail\Views\CanvasResized;
use Surface\Engines\FrameResponse;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;

/*
| A canvas on GTK windows that are shown: a widget has a size and a scale only in one. A canvas is a picture in a
| scrolled window; surface() reports its pixel size (its size in units times its window's scale) and the one format
| it shows, present() puts a frame's memory on the picture, and a watched canvas says when its size changes.
|
| ext-posi, used here and nowhere else in this package, allocates the memory the two cases that show a frame hand the
| canvas (posi_mem_alloc, freed by OwnedNativeMemory below). It is a test-only dependency: where it is not loaded,
| each of those two cases is skipped with a message that names ext-posi.
*/
afterEach(fn () => closeAll());

/** Native memory that is freed when the last reference to it goes. */
class OwnedNativeMemory
{
    public readonly int $address;

    public function __construct(int $size)
    {
        $this->address = posi_mem_alloc($size);
    }

    public function __destruct()
    {
        posi_mem_free($this->address);
    }
}

/** A drawn response whose frame gives only memory of $width by $height pixels, premultiplied BGRA, in $rects. */
function canvasFrame(int $width, int $height, array $rects): FrameResponse
{
    $owner = new OwnedNativeMemory($width * $height * 4);
    $memory = new PixelMemory($owner->address, $width, $height, $width * 4, FormatSpec::bgra8Premultiplied(), $owner);
    $frame = new class($memory) implements Frame {
        public function __construct(private PixelMemory $memory) {}

        public function size(): array
        {
            return [$this->memory->width, $this->memory->height];
        }

        public function scale(): float
        {
            return 1.0;
        }

        public function gives(): array
        {
            return [PixelMemory::class];
        }

        public function give(string $form): object
        {
            return $form === PixelMemory::class ? $this->memory : throw EngineException::formNotGiven($form, $this->gives());
        }

        public function release(): void {}
    };

    return new FrameResponse($frame, FrameOutcome::DRAWN, $rects, []);
}

/** A window with a canvas that fills it, given time to finish opening and take the size the layout gives it. */
function canvasWindow(): array
{
    $window = openWindow('main', 400, 300);
    $canvas = $window->column('root')->canvas('draw')->fill();
    pumpUntil(fn (): bool => ! in_array(0, $canvas->size(), true));
    pumpFor(0.6);
    takeMail();

    return [$window, $canvas];
}

/** @return list<CanvasResized> */
function canvasResizes(array $mail): array
{
    return array_values(array_filter($mail, fn (object $m): bool => $m instanceof CanvasResized));
}

/** The texture the canvas's picture shows, or null for none. */
function canvasTexture(object $canvas): ?GdkTexture
{
    $paintable = (fn () => $this->picture)->call($canvas)->getPaintable();

    return $paintable instanceof GdkTexture ? $paintable : null;
}

it('reports its size in pixels, the scale of its own window and the one format GTK takes', function (): void {
    [$window, $canvas] = canvasWindow();

    $surface = $canvas->surface();
    $scale = $window->native()->getSurface()->getScale();
    [$width, $height] = $canvas->size();

    expect($surface->scale())->toBe($scale)
        ->and($surface->size())->toBe([(int) round($width * $scale), (int) round($height * $scale)])
        ->and($width)->toBeGreaterThan(0)
        ->and($surface->formats())->toEqual([FormatSpec::bgra8Premultiplied()]);
});

it('puts a frame\'s memory on its picture', function (): void {
    [, $canvas] = canvasWindow();
    [$width, $height] = $canvas->surface()->size();

    $canvas->present(canvasFrame($width, $height, [[0, 0, $width, $height]]));
    $texture = canvasTexture($canvas);

    expect($texture)->toBeInstanceOf(GdkTexture::class)
        ->and([$texture->getWidth(), $texture->getHeight()])->toBe([$width, $height]);
})->skip(! function_exists('posi_mem_alloc'), 'needs ext-posi for a native address');

it('keeps its size when it shows two frames in a row', function (): void {
    [, $canvas] = canvasWindow();
    [$width, $height] = $canvas->surface()->size();
    $size = $canvas->size();

    $canvas->present(canvasFrame($width, $height, [[0, 0, $width, $height]]));
    pumpFor(0.2);
    $canvas->present(canvasFrame($width, $height, [[0, 0, 8, 8]]));
    pumpFor(0.2);

    expect($canvas->size())->toBe($size)
        ->and($canvas->surface()->size())->toBe([$width, $height])
        ->and(canvasTexture($canvas)->getWidth())->toBe($width);
})->skip(! function_exists('posi_mem_alloc'), 'needs ext-posi for a native address');

it('says that its size changed while it is watched, each state once', function (): void {
    [$window, $canvas] = canvasWindow();

    $canvas->watchSize();
    $first = canvasResizes(mailUntil('CanvasResized'));
    expect($first)->not->toBeEmpty();

    $before = $canvas->size();
    nativeResize($window, 520, 410);
    pumpUntil(fn (): bool => $canvas->size() !== $before);
    pumpFor(0.2);
    $posted = canvasResizes(takeMail());
    $surface = $canvas->surface();
    $states = array_map(fn (CanvasResized $mail): array => [$mail->width, $mail->height, $mail->scale], $posted);

    expect($posted)->not->toBeEmpty();
    foreach ($states as $i => $state) {
        if ($i > 0) {
            expect($state)->not->toBe($states[$i - 1]);
        }
    }

    expect(end($states))->toBe([...$surface->size(), $surface->scale()])
        ->and(end($posted)->path)->toBe($canvas->path());

    pumpFor(0.3);

    expect(canvasResizes(takeMail()))->toBe([]);
});

it('says nothing about its size while it is not watched', function (): void {
    [$window, $canvas] = canvasWindow();

    $before = $canvas->size();
    nativeResize($window, 520, 410);
    pumpUntil(fn (): bool => $canvas->size() !== $before);
    pumpFor(0.2);

    expect(canvasResizes(takeMail()))->toBe([]);
});

it('says nothing about its size once it is removed', function (): void {
    [$window, $canvas] = canvasWindow();
    $canvas->watchSize();
    mailUntil('CanvasResized');
    $canvas->remove();
    takeMail();

    nativeResize($window, 520, 410);
    pumpFor(0.4);

    expect(canvasResizes(takeMail()))->toBe([]);
});
