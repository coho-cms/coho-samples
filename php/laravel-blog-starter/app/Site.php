<?php

namespace App;

use App\Content\BlogPost;
use App\Content\TeamMember;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * The site's name, its locale, how dates look, and markdown as HTML. The views use it as `Site`.
 */
final class Site
{
    /** The site's name, shown in the header and in every page's title. */
    public static function name(): string
    {
        return 'Field notes';
    }

    /** The locale the content is read in, for the page's language and its dates. */
    public static function locale(): string
    {
        return config('coho.locale') ?: 'en-US';
    }

    /** A date such as `October 1, 2026`, as the locale writes it. */
    public static function date(DateTimeInterface $date): string
    {
        return Carbon::instance($date)->utc()->locale(str_replace('-', '_', self::locale()))->isoFormat('LL');
    }

    /** A post's author, when the post was read with its links: without them it is only a stub. */
    public static function author(BlogPost $post): ?TeamMember
    {
        return $post->author instanceof TeamMember ? $post->author : null;
    }

    /**
     * A markdown field, such as a post's body, as HTML. Any HTML an author typed into it is
     * shown as text, not run.
     */
    public static function markdown(?string $text): HtmlString
    {
        return new HtmlString(Str::markdown($text ?? '', ['html_input' => 'escape', 'allow_unsafe_links' => false]));
    }
}
