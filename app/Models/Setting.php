<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One row: how this business has set up eQueue. */
class Setting extends Model
{
    protected $fillable = ['business_name', 'accent', 'accepting'];

    protected function casts(): array
    {
        return ['accepting' => 'boolean'];
    }

    public static function current(): self
    {
        return static::query()->firstOrFail();
    }

    /** Ink or white, whichever is easier to read on the accent colour. */
    public function onAccent(): string
    {
        $channels = array_map(function (string $hex) {
            $c = hexdec($hex) / 255;

            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($this->accent, '#'), 2));
        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        // WCAG contrast against white, and against ink (luminance about 0.007).
        return 1.05 / ($luminance + 0.05) > ($luminance + 0.05) / 0.057 ? '#FFFFFF' : '#16150F';
    }
}
