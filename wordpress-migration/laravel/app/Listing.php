<?php

namespace App;

use App\Content\BlogPost;

/** One page of a list of posts, and where the pages on either side of it are. */
final class Listing
{
    /**
     * @param list<BlogPost> $posts The posts on this page.
     * @param string $path The address of the first page.
     */
    private function __construct(
        public readonly array $posts,
        public readonly int $number,
        public readonly int $pages,
        private readonly string $path,
    )
    {
    }

    /**
     * @param list<BlogPost> $posts Every post in the list.
     */
    public static function page(array $posts, int $number, string $path): self
    {
        $size = config('site.per_page');

        return new self(
            array_slice($posts, ($number - 1) * $size, $size),
            $number,
            max(1, (int) ceil(count($posts) / $size)),
            $path,
        );
    }

    /**
     * The first few of a list, with no second page.
     *
     * @param list<BlogPost> $posts
     */
    public static function first(array $posts, int $count): self
    {
        return new self(array_slice($posts, 0, $count), 1, 1, '/');
    }

    public function newer(): ?string
    {
        return $this->number > 1 ? $this->at($this->number - 1) : null;
    }

    public function older(): ?string
    {
        return $this->number < $this->pages ? $this->at($this->number + 1) : null;
    }

    /** `/notes/page/2/`, as WordPress has it. */
    private function at(int $number): string
    {
        return $number === 1 ? $this->path : "{$this->path}page/{$number}/";
    }
}
