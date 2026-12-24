# The Spall & Ravel site, in Laravel

It reads its content from Coho, where the [migration](../README.md) put it.
[Read it from Laravel](../05_READ_IT_FROM_LARAVEL.md) says how to run it, and how it works.

```
laravel/
├── app/
│   ├── Content/            classes for the content types, made by coho-codegen
│   ├── Http/Controllers/   finds what is at an address, picks its view, and sends what is typed into a form
│   ├── Http/Middleware/    which language an address is in
│   ├── Library.php         what the site asks of the content: addresses, redirects, lists, menus, and settings
│   ├── Listing.php         one page of a list of posts
│   ├── Mail/               an enquiry, as an email
│   ├── Markdown/           how a picture in a body is shown
│   └── Site.php            titles, dates, money, and Markdown as HTML
├── lang/                   the site's own words, in German
├── config/site.php         which languages there are, how long a list is, how long content is kept, and where enquiries go
├── resources/views/
│   ├── sections/           a view for each component, with its name
│   └── parts/              lists of posts and projects, galleries, and menus
├── public/site.css         how it all looks
├── coho-ir.json            the content model that the classes are made from
└── tests/                  every page, read from ../expected
```

| Command | |
|---|---|
| `composer test` | Visits every page. Needs no network and no token |
| `composer analyse` | Checks the code against the content types, with PHPStan |
| `composer content` | Reads the content model again, and makes the classes. Needs `COHO_TOKEN` |

For a site of your own, start from the smaller
[laravel-blog-starter](../../php/laravel-blog-starter/README.md).
