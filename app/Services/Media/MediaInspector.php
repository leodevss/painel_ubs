<?php

namespace App\Services\Media;

use App\Enums\MediaKind;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/** Calcula tamanho, tipo e hash do arquivo. O hash é o que a TV usa para saber se precisa baixar de novo. */
class MediaInspector
{
    public function fill(Media $media): void
    {
        $disk = Storage::disk($media->disk);

        if (! $media->path || ! $disk->exists($media->path)) {
            return;
        }

        $media->size = $disk->size($media->path);
        $media->mime = $disk->mimeType($media->path) ?: $media->mime;
        $media->kind = MediaKind::fromMime($media->mime);

        $stream = $disk->readStream($media->path);
        $ctx = hash_init('sha256');
        hash_update_stream($ctx, $stream);
        fclose($stream);
        $media->hash = hash_final($ctx);
    }
}
