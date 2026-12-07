<?php

namespace Tests;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Coho, for a test: it answers the blog's reads from tests/Fixtures/content.php, as Coho
 * would, without a network. Bound as the app's PSR-18 client, it is what the Coho client
 * reads through.
 */
final class FakeCoho implements ClientInterface
{
    /** @var list<string> The path and query of each request made. */
    public array $requests = [];

    /** @var array<string, array<string, mixed>> */
    private array $entries;

    /** Set to answer every request with this status, as when a token is wrong. */
    public ?int $failWith = null;

    public function __construct()
    {
        $this->entries = require __DIR__ . '/Fixtures/content.php';
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        parse_str($request->getUri()->getQuery(), $query);
        $this->requests[] = $path . ($query === [] ? '' : '?' . $request->getUri()->getQuery());

        if ($this->failWith !== null)
        {
            return self::problem($this->failWith, 'UNAUTHORIZED', 'The token is not valid');
        }
        $depth = (int) ($query['depth'] ?? 0);

        if (preg_match('#/entries-by-slug/([^/]+)$#', $path, $match) === 1)
        {
            $slug = rawurldecode($match[1]);
            foreach ($this->entries as $entry)
            {
                if ($entry['slug'] === $slug)
                {
                    return self::json($this->graph([$entry['id']], $depth));
                }
            }
            return self::problem(404, 'ENTRY_NOT_FOUND', "No entry with slug '{$slug}'");
        }

        if (str_ends_with($path, '/entries'))
        {
            $posts = array_filter($this->entries, static fn (array $entry): bool => $entry['type'] === ($query['type'] ?? null));
            // Newest first, as the blog asks for them.
            usort($posts, static fn (array $a, array $b): int => strcmp($b['fields']['publishedAt'] ?? '', $a['fields']['publishedAt'] ?? ''));
            return self::json($this->graph(array_column($posts, 'id'), $depth) + ['hasMore' => false]);
        }

        return self::problem(404, 'NOT_FOUND', 'No such route');
    }

    /**
     * The entries with these ids, and what they link to, as far as the depth reaches.
     *
     * @param list<string> $roots
     * @return array{roots: list<string>, entries: array<string, mixed>, unresolved: array<string, string>}
     */
    private function graph(array $roots, int $depth): array
    {
        $entries = [];
        $unresolved = [];
        $level = $roots;
        for ($at = 0; $level !== []; $at++)
        {
            $next = [];
            foreach ($level as $id)
            {
                $entries[$id] = $this->entries[$id];
                foreach (['author', 'tags', 'related'] as $field)
                {
                    foreach ((array) ($this->entries[$id]['fields'][$field] ?? []) as $target)
                    {
                        if (isset($entries[$target]))
                        {
                            continue;
                        }
                        if (!isset($this->entries[$target]))
                        {
                            $unresolved[$target] = 'absent';
                        }
                        elseif ($at >= $depth)
                        {
                            $unresolved[$target] = 'depth';
                        }
                        else
                        {
                            $next[] = $target;
                        }
                    }
                }
            }
            $level = array_values(array_unique($next));
        }
        return ['roots' => $roots, 'entries' => $entries, 'unresolved' => array_diff_key($unresolved, $entries)];
    }

    /**
     * @param array<string, mixed> $body
     */
    private static function json(array $body): ResponseInterface
    {
        return new Response(200, ['content-type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }

    private static function problem(int $status, string $code, string $detail): ResponseInterface
    {
        return new Response($status, ['content-type' => 'application/problem+json'], json_encode([
            'code' => $code,
            'title' => $detail,
            'status' => $status,
            'detail' => $detail,
        ], JSON_THROW_ON_ERROR));
    }
}
