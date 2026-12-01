<?php

namespace App\Models;

use App\Enums\MediaKind;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Vídeo ou imagem de campanha de saúde. */
class Media extends Model
{
    use BelongsToTenant;

    protected $table = 'media';

    protected $fillable = [
        'tenant_id', 'title', 'kind', 'disk', 'path', 'mime', 'size', 'hash', 'duration_seconds', 'active',
    ];

    protected function casts(): array
    {
        return [
            'kind' => MediaKind::class,
            'size' => 'integer',
            'active' => 'boolean',
        ];
    }

    /** URL com o hash na query: se o arquivo muda, a TV baixa de novo; se não muda, usa o cache. */
    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path).'?v='.substr((string) $this->hash, 0, 16);
    }
}
