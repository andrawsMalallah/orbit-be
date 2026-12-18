<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * One row per setting. A setting without a row was never changed, so the site shows its
 * default text. The defaults live in the frontend (src/utils/siteDefaults.js).
 */
class SiteSetting extends Model
{
    /** Where the CV is stored. Only CvController changes it, because the file has to change with it. */
    public const string CV_PATH = 'cv_path';

    /** The name visitors see. Emails are signed with it too. */
    public const string SITE_TITLE = 'site_title';

    /** Settings that are on or off. */
    private const array SWITCHES = ['show_availability', 'show_hero_buttons'];

    /** Settings that hold an ordered list. */
    private const array LISTS = ['menu', 'social_links', 'skills'];

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Every value is stored as text, so switches and lists are converted on the way in and out.
     *
     * @return Attribute<mixed, mixed>
     */
    protected function value(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value, array $attributes) => match (true) {
                in_array($attributes['key'], self::SWITCHES, true) => $value === '1',
                in_array($attributes['key'], self::LISTS, true) => json_decode($value ?? '[]', true),
                default => $value,
            },
            set: fn (mixed $value, array $attributes) => match (true) {
                in_array($attributes['key'], self::SWITCHES, true) => $value ? '1' : '0',
                in_array($attributes['key'], self::LISTS, true) => json_encode($value ?? []),
                default => $value,
            },
        );
    }

    /**
     * Settings that can be listed and edited as they are.
     *
     * @param  Builder<SiteSetting>  $query
     */
    #[Scope]
    protected function editable(Builder $query): void
    {
        $query->where('key', '!=', self::CV_PATH);
    }
}
