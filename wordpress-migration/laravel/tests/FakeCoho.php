<?php

namespace Tests;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Coho, for a test: it answers the site's reads from ../expected, which is what the migration
 * makes of WordPress. So the tests visit the whole site, with no network and no account.
 * Bound as the app's PSR-18 client, it is what the Coho client reads through.
 */
final class FakeCoho implements ClientInterface
{
    private const LOCALES = ['en-US', 'de-DE'];

    /** @var array<string, array<string, array<string, mixed>>> By language, and then by slug, which is the id here too. */
    public array $entries = [];

    /** Set to answer every request with this status, as when a token is wrong. */
    public ?int $failWith = null;

    /** @var array<string, bool> Whether each asset is a PDF, by slug. */
    private array $pdf = [];

    public function __construct()
    {
        foreach (self::read(__DIR__ . '/../../migrate/ledger.json') as $from => $item)
        {
            if (str_starts_with($from, 'attachment:'))
            {
                $this->pdf[$item['slug']] = str_starts_with($item['key'], 'pdf-');
            }
        }

        foreach (glob(__DIR__ . '/../../expected/*.json') ?: [] as $file)
        {
            $entry = self::read($file);
            // Coho writes down the assets that the words name in any language, and sends them all.
            preg_match_all('/\]\(asset:([a-z0-9-]+)/', (string) json_encode($entry['fields']), $named);
            foreach (self::LOCALES as $locale)
            {
                $this->entries[$locale][$entry['slug']] = [
                    'id' => $entry['slug'],
                    'slug' => $entry['slug'],
                    'type' => $entry['type'],
                    'locale' => $locale,
                    'fields' => $this->deliver($entry['fields'], $locale) + ['_bodyAssets' => array_map($this->asset(...), array_values(array_unique($named[1])))],
                ];
            }
        }
    }

    /**
     * An entry with some of its fields changed in one language, as if an editor had been there.
     *
     * @param array<string, mixed> $fields
     */
    public function change(string $slug, array $fields, string $locale = 'en-US'): void
    {
        $this->entries[$locale][$slug]['fields'] = $fields + $this->entries[$locale][$slug]['fields'];
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        if ($this->failWith !== null)
        {
            return self::json(['code' => 'UNAUTHORIZED', 'title' => 'The token is not valid', 'status' => $this->failWith], $this->failWith);
        }

        parse_str($request->getUri()->getQuery(), $query);
        $path = $request->getUri()->getPath();
        $depth = (int) ($query['depth'] ?? 0);
        // The site asks for a language every time. Coho would send a request with none every language.
        $entries = $this->entries[$query['locale']];

        if (preg_match('#/entries(?:-by-slug)?/([^/]+)$#', $path, $match) === 1 && isset($entries[$match[1]]))
        {
            return self::json($this->graph($entries, [$match[1]], $depth));
        }

        if (str_ends_with($path, '/entries'))
        {
            $field = ltrim($query['order'] ?? 'publishedAt', '-');
            $found = array_values(array_filter($entries, fn (array $entry): bool => $entry['type'] === $query['type']));
            usort($found, fn (array $a, array $b): int => ($a['fields'][$field] ?? null) <=> ($b['fields'][$field] ?? null));
            if (str_starts_with($query['order'] ?? '', '-'))
            {
                $found = array_reverse($found);
            }
            $from = (int) ($query['offset'] ?? 0);
            // Fewer than are asked for, as Coho may, so that the site has to ask again.
            $page = array_slice($found, $from, 12);

            return self::json($this->graph($entries, array_column($page, 'id'), $depth) + ['hasMore' => $from + count($page) < count($found)]);
        }

        return self::json(['code' => 'NOT_FOUND', 'title' => 'Not found', 'status' => 404], 404);
    }

    /**
     * What a field holds, as delivery gives it: one language, ids for entries, and whole assets. A
     * field with no words in the language is left out.
     */
    private function deliver(mixed $value, string $locale): mixed
    {
        if (is_array($value))
        {
            $delivered = [];
            foreach ($value as $key => $each)
            {
                if (is_array($each) && $each !== [] && array_diff(array_keys($each), self::LOCALES) === [])
                {
                    $each = $each[$locale] ?? null;
                }
                if ($each !== null)
                {
                    $delivered[$key] = $this->deliver($each, $locale);
                }
            }

            return $delivered;
        }
        if (is_string($value) && preg_match('/^(entry|asset):([a-z0-9-]+)$/D', $value, $match) === 1)
        {
            return $match[1] === 'entry' ? $match[2] : $this->asset($match[2]);
        }

        return $value;
    }

    /** @return array<string, mixed> */
    private function asset(string $slug): array
    {
        $url = "https://assets.test/{$slug}";

        return $this->pdf[$slug]
            ? ['id' => $slug, 'slug' => $slug, 'title' => $slug, 'url' => "{$url}.pdf", 'file' => ['mediaType' => 'application/pdf', 'byteSize' => 1, 'filename' => "{$slug}.pdf"]]
            : ['id' => $slug, 'slug' => $slug, 'title' => $slug, 'alt' => "About {$slug}", 'url' => "{$url}.png", 'imageUrl' => "{$url}/image", 'file' => ['mediaType' => 'image/png', 'byteSize' => 1, 'width' => 1600, 'height' => 1000, 'filename' => "{$slug}.png"]];
    }

    /**
     * The entries with these ids, and what they link to, as far as the depth reaches.
     *
     * @param array<string, array<string, mixed>> $all In one language.
     * @param list<string> $roots
     * @return array<string, mixed>
     */
    private function graph(array $all, array $roots, int $depth): array
    {
        $entries = [];
        $unresolved = [];
        for ($level = $roots, $at = 0; $level !== []; $at++)
        {
            $next = [];
            foreach ($level as $id)
            {
                $entries[$id] = $all[$id];
                foreach (['parent', 'office', 'team', 'sectors', 'relatedProjects', 'author', 'categories', 'tags', 'related'] as $field)
                {
                    array_push($next, ...(array) ($entries[$id]['fields'][$field] ?? []));
                }
                foreach ($entries[$id]['fields']['sections'] ?? [] as $section)
                {
                    array_push($next, ...array_filter([$section['section'] ?? null, $section['category'] ?? null, $section['form'] ?? null]));
                }
                array_push($next, ...self::inMenu([...$entries[$id]['fields']['main'] ?? [], ...$entries[$id]['fields']['footer'] ?? []]));
            }
            $next = array_values(array_unique(array_filter($next, fn (string $id): bool => !isset($entries[$id]))));
            if ($at >= $depth)
            {
                $unresolved = array_fill_keys($next, 'depth');
                break;
            }
            $level = $next;
        }

        return ['roots' => $roots, 'entries' => $entries, 'unresolved' => (object) $unresolved];
    }

    /**
     * The entries that menu items point at, at every level.
     *
     * @param list<array<string, mixed>> $items
     * @return list<string>
     */
    private static function inMenu(array $items): array
    {
        $found = [];
        foreach ($items as $item)
        {
            array_push($found, ...array_filter([$item['entry'] ?? null]), ...self::inMenu($item['items'] ?? []));
        }

        return $found;
    }

    /** @return array<string, mixed> */
    private static function read(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $body */
    private static function json(array $body, int $status = 200): ResponseInterface
    {
        return new Response($status, ['content-type' => $status < 400 ? 'application/json' : 'application/problem+json'], json_encode($body, JSON_THROW_ON_ERROR));
    }
}
