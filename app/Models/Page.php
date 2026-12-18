<?php

namespace App\Models;

use App\Enums\PageType;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = [
        'slug',
        'type',
        'title',
        'content',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'type' => PageType::class,
            'content' => 'array',
            'is_published' => 'boolean',
        ];
    }
}
