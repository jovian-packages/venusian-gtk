<?php

namespace Jovian\Toolkits\GTK\UI;

use GBytes;
use GdkMemoryFormat;
use GdkMemoryTexture;
use GdkMemoryTextureBuilder;
use GdkRectangle;
use GdkTexture;
use CairoRegion;
use GtkContentFit;
use GtkPicture;
use GtkPolicyType;
use GtkScrolledWindow;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;
use Surface\Toolkits\UI\TKCanvas;
use Surface\Toolkits\ToolkitException;
use Jovian\Toolkits\GTK\UI\Concerns\GtkNative;

/**
 * A GtkPicture that shows a frame from its memory, inside a scrolled window of its own. The picture's natural size is
 * its texture's, which is the canvas's pixel size and so more than its size in units on a screen of a higher scale;
 * left to the layout it would ask for room the frame made. With both policies external, the scrolled window allocates
 * the picture its own size and reports none of the picture's, and the picture can shrink to nothing: the canvas's size
 * is the layout's alone.
 *
 * A texture's bytes never change after it is made, so each frame is a copy of the memory (GBytes) and a new texture;
 * where GTK builds textures (4.16 and newer), the builder is told the texture before and the rects that changed, so
 * GTK redraws only those.
 */
class GtkCanvas extends TKCanvas
{
    use GtkNative {
        releaseNative as private releaseWidget;
    }

    private ?GtkPicture $picture = null;

    /** The texture the picture shows now: the next frame is built from it. */
    private ?GdkTexture $texture = null;

    protected function bootstrapNative(): void
    {
        $this->picture = GtkPicture::new();
        $this->picture->setCanShrink(true);
        $this->picture->setContentFit(GtkContentFit::FILL);

        $scrolled = GtkScrolledWindow::new();
        $scrolled->setPolicy(GtkPolicyType::EXTERNAL, GtkPolicyType::EXTERNAL);
        $scrolled->setChild($this->picture);
        $this->adoptNative($scrolled);
    }

    protected function readPixelSize(): array
    {
        $scale = $this->readScale();

        return [(int) round($this->native->getWidth() * $scale), (int) round($this->native->getHeight() * $scale)];
    }

    /**
     * The surface's fractional scale once the widget is on one, else the widget's own integer factor: GTK rounds the
     * fractional scale up, so a pixel size from the factor alone would be wrong on a screen at 1.25 or 1.5.
     */
    protected function readScale(): float
    {
        $surface = $this->native->getNative()?->getSurface();

        return is_null($surface) ? (float) $this->native->getScaleFactor() : $surface->getScale();
    }

    protected function readFormat(): FormatSpec
    {
        return FormatSpec::bgra8Premultiplied();
    }

    /**
     * @throws ToolkitException When GTK makes no texture of the memory.
     */
    protected function applyMemory(PixelMemory $memory, array $rects): void
    {
        $bytes = GBytes::new($memory->address, $memory->stride * $memory->height);
        $texture = is_null($bytes) ? null : $this->textureOf($bytes, $memory, $rects);
        if (is_null($texture)) {
            throw new ToolkitException("GTK makes no texture of {$memory->width} by {$memory->height} pixels for '{$this->path()}'.");
        }

        $this->picture->setPaintable($texture);
        $this->texture = $texture;
    }

    /**
     * @param list<array{int, int, int, int}> $rects
     */
    private function textureOf(GBytes $bytes, PixelMemory $memory, array $rects): ?GdkTexture
    {
        if (! class_exists(GdkMemoryTextureBuilder::class)) {
            return GdkMemoryTexture::new($memory->width, $memory->height, GdkMemoryFormat::B8G8R8A8_PREMULTIPLIED, $bytes, $memory->stride);
        }

        $builder = GdkMemoryTextureBuilder::new();
        $builder->setBytes($bytes);
        $builder->setWidth($memory->width);
        $builder->setHeight($memory->height);
        $builder->setFormat(GdkMemoryFormat::B8G8R8A8_PREMULTIPLIED);
        $builder->setStride($memory->stride);

        if (! is_null($this->texture) && $this->texture->getWidth() === $memory->width && $this->texture->getHeight() === $memory->height) {
            $region = CairoRegion::create();
            foreach ($rects as [$x, $y, $width, $height]) {
                $region->unionRectangle(new GdkRectangle($x, $y, $width, $height));
            }
            $builder->setUpdateTexture($this->texture);
            $builder->setUpdateRegion($region);
        }

        return $builder->build();
    }

    protected function releaseNative(): void
    {
        $this->picture?->setPaintable(null);
        $this->picture = null;
        $this->texture = null;
        $this->releaseWidget();
    }
}
