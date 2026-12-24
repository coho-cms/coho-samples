<?php

namespace App;

use App\Content\CallToAction;
use App\Content\Category;
use App\Content\FeatureList;
use App\Content\Form;
use App\Content\FormLink;
use App\Content\Hero;
use App\Content\PullQuote;
use App\Content\QuestionList;
use App\Content\RichText;
use App\Content\Routable;
use App\Content\SharedSection;
use App\Content\SharedSectionLink;
use App\Content\Tag;
use App\Content\TeamMember;
use App\Markdown\Pictures;
use Coho\Delivery\Entry;
use Coho\Delivery\Item;
use Coho\Delivery\Unresolved;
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

    /** The language this page is in: the one its address belongs to, which Middleware\Language found. */
    public static function locale(): string
    {
        $locale = app()->getLocale();

        return isset(self::languages()[$locale]) ? $locale : self::ownLocale();
    }

    /** The site's own language, which is what a reader gets for the few words that have no other. */
    public static function ownLocale(): string
    {
        return array_key_first(self::languages());
    }

    /** @return non-empty-array<string, string> Every language the site is in, by its locale, with its own name for itself. */
    public static function languages(): array
    {
        return config('site.languages');
    }

    /**
     * The entries that are in this page's language, of the ones that something links to. One that
     * is only in another has no address here, so there is nowhere for a link to it to go.
     *
     * @template T of Entry
     * @param iterable<T|Unresolved> $entries
     * @return list<T>
     */
    public static function here(iterable $entries): array
    {
        $here = [];
        foreach ($entries as $entry)
        {
            if ($entry instanceof Entry && self::path($entry) !== null)
            {
                $here[] = $entry;
            }
        }

        return $here;
    }

    /**
     * The sections that have something to say in this page's language. A translation can have a
     * part that the other does not, and Coho sends that part with no words in it.
     *
     * @param list<Item> $sections
     * @return list<Item>
     */
    public static function spoken(array $sections): array
    {
        return array_values(array_filter($sections, fn (object $section): bool => match (true)
        {
            $section instanceof RichText => $section->body,
            $section instanceof PullQuote => $section->words,
            $section instanceof Hero, $section instanceof CallToAction => $section->heading,
            $section instanceof FeatureList => $section->features[0]->heading ?? null,
            $section instanceof QuestionList => $section->questions[0]->question ?? null,
            $section instanceof SharedSectionLink => $section->section instanceof SharedSection ? $section->section->body : null,
            $section instanceof FormLink => $section->form instanceof Form ? $section->form->title : null,
            default => true,
        } !== null));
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
