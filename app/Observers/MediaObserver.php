<?php

namespace App\Observers;

use App\Models\Media;
use App\Services\Media\MediaInspector;
use Illuminate\Support\Facades\Storage;

class MediaObserver
{
    public function saving(Media $media): void
    {
        if ($media->isDirty('path') || ! $media->hash) {
            app(MediaInspector::class)->fill($media);
        }
    }

    public function updated(Media $media): void
    {
        if ($media->wasChanged('path') && $old = $media->getOriginal('path')) {
            Storage::disk($media->disk)->delete($old);
        }
    }

    public function deleted(Media $media): void
    {
        Storage::disk($media->disk)->delete($media->path);
    }
}
