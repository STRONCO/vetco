<?php

namespace App\Core\Concerns;

use App\Core\Models\MediaAttachment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasMediaAttachments
{
    public function attachments(): MorphMany
    {
        return $this->morphMany(MediaAttachment::class, 'attachable')->latest('id');
    }
}
