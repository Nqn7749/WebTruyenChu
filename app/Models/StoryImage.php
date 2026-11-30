<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StoryImage extends Model
{
    /** Most images one story can hold. */
    public const MAX_PER_STORY = 30;

    /** Most files accepted in one upload. */
    public const MAX_PER_UPLOAD = 10;

    protected $fillable = ['story_id', 'path', 'caption', 'sort_order'];

    public function story()
    {
        return $this->belongsTo(Story::class);
    }

    /** Relative URL (/storage/...) so it works on any host or port. */
    public function url(): string
    {
        return Storage::url($this->path);
    }
}
