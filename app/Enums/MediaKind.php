<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MediaKind: string implements HasLabel
{
    case Video = 'video';
    case Image = 'imagem';

    public function getLabel(): string
    {
        return match ($this) {
            self::Video => 'Vídeo',
            self::Image => 'Imagem',
        };
    }

    public static function fromMime(?string $mime): self
    {
        return str_starts_with((string) $mime, 'image/') ? self::Image : self::Video;
    }
}
