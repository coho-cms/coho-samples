<?php

namespace App;

use App\Content\Category;
use App\Content\Routable;
use App\Content\Tag;
use App\Content\TeamMember;
use App\Markdown\Pictures;
use Coho\Delivery\Entry;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * What an entry is called and where it is, how dates and money look, and Markdown as HTML.
 * The views use it as `Site`.
 */
final class Site
{
    /** An address that a phone can ring. */
    public static function tel(string $phone): string
    {
        return 'tel:' . preg_replace('/[^+\d]/', '', $phone);
    }

    /** The locale the content is read in, for the page's language and its dates. */
    public static function locale(): string
    {
        return config('coho.locale') ?: 'en-US';
    }

    /** What an entry is called. A person has a full name, and a category or a tag has a name. */
    public static function title(Entry $entry): string
    {
        return match (true)
        {
            $entry instanceof TeamMember => $entry->fullName,
            $entry instanceof Category, $entry instanceof Tag => $entry->name,
            default => $entry->title ?? null,
        } ?? $entry->slug;
    }

    /** An entry's address, if it has one: `/projects/elm-street-culvert/`. */
    public static function path(Entry $entry): ?string
    {
        return $entry instanceof Routable ? ($entry->path ?? null) : null;
    }

    /** A date such as `October 1, 2026`, as the locale writes it. */
    public static function date(DateTimeInterface $date): string
    {
        return Carbon::instance($date)->utc()->locale(str_replace('-', '_', self::locale()))->isoFormat('LL');
    }

    /** A whole number of dollars, such as `$184,000`. */
    public static function money(float $amount): string
    {
        return '$' . number_format($amount);
    }

    /**
     * An entry's Markdown as HTML, with the pictures it names. Any HTML an author typed into it
     * is shown as text, not run.
     */
    public static function prose(Entry $entry, ?string $text): HtmlString
    {
        return new HtmlString(Str::markdown(
            $entry->prose($text) ?? '',
            ['html_input' => 'escape', 'allow_unsafe_links' => false],
            [new Pictures($entry->bodyAssets)],
        ));
    }
}
