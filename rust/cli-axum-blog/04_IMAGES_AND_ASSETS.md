# 4. Images and downloads

This page gives each blog post an image and a list of files to download. You upload the
files to Coho as assets, add two asset fields to the `blogPost` type, and link the posts to
the assets. Then the blog shows them with two helpers from the SDK: a small thumbnail on each post
in the list, a wide image across the top of each post, cropped around the part that
matters, and a link to download each file.

You need the blog from [Build the Axum blog](03_APPLICATION.md).

The CLI steps run from inside this folder, `cli-axum-blog`, as on page 1. The files are in
the repository's `sample-assets` folder, two levels up:

```
coho-samples/
├── sample-assets/
│   ├── culvert.png                   a diagram of a culvert under a road
│   ├── roundabout.png                a diagram of a roundabout
│   └── roundabout-functionality.pdf  a guide to how a roundabout works
└── rust/cli-axum-blog/               where you run the commands
```

If you have already worked through the Node.js sample's page 4 in the same project, the
assets and fields are there: skip to step 4.

## 1. Upload the files

An asset is a file Coho stores and serves from its own CDN, with a slug, a title, alt text
for images, and a focal point: where a crop centres. Upload the two images, each with
its alt text and focal point:

```bash
coho asset upload ../../sample-assets/roundabout.png --title "Roundabout anatomy" \
    --alt "Diagram of a single-lane roundabout, with its central island, splitter islands and crossings" \
    --focal 0.5,0.52
```

```bash
coho asset upload ../../sample-assets/culvert.png --title "Culvert through a road embankment" \
    --alt "Cutaway of a road embankment, showing the culvert pipe that carries a stream under the road" \
    --focal 0.5,0.6
```

The focal point is a pair of fractions, across and down: `0.5,0.52` is the middle of the
roundabout's central island. Then upload the PDF. A PDF has no alt text or focal point,
just a title:

```bash
coho asset upload ../../sample-assets/roundabout-functionality.pdf --title "How a roundabout works"
```

Each upload says what it stored, and warns that asset URLs are public: anyone with the URL
can open the file, even one only a draft links to. Each slug comes from the filename, so the
assets are `roundabout`, `culvert` and `roundabout-functionality`. List them:

```bash
coho asset list
```

## 2. Add asset fields to the type

[`types/blogPost-with-assets.json`](types/blogPost-with-assets.json) is the `blogPost` type
from page 1, with two fields added at the end:

```json
{ "id": "image",     "name": "Image",     "type": "asset", "accept": ["image/*"] },
{ "id": "downloads", "name": "Downloads", "type": "asset", "many": true, "max": 5, "accept": ["application/pdf"] }
```

An `asset` field links assets, as a `reference` field links entries. `accept` says which
media types it takes: any image for `image`, and only PDFs for `downloads`. `many` makes
`downloads` a list, of at most five.

The type already exists, so Coho needs to know you are changing the version you last saw. This ensures
that no one else sneaks in and makes a change while you're not looking.

Read the type, and note its ETag:

```bash
coho type get blogPost
```

Then put the new definition, passing that ETag as it is shown, quotes and all:

```bash
coho type put --file types/blogPost-with-assets.json --if-match '<etag>'
```

Adding fields changes no entry: the posts simply have no image or downloads yet.

## 3. Link the posts to the assets

Name each asset by its slug, with an `@`, as you named entries on page 1. The CLI looks the
slug up among the assets, because the field is an asset field:

```bash
coho entry put @roundabout-second-opinion --set image=@roundabout \
    --set 'downloads=["@roundabout-functionality"]'
```

```bash
coho entry put @elm-street-drainage --set image=@culvert
```

Coho checks each link against the field's `accept`, using the media type it found in the
file, not its name. Linking the PDF as an `image` is refused with `VALIDATION_FAILED`.

## 4. Regenerate the types

The site's types come from the content types, so they need generating again. In `blog-site`,
pull the types from `dev`, and generate:

```bash
cd ~/workarea/blog-site
```

```bash
coho-codegen pull && coho-codegen generate
```

`src/content/blog_post.rs` now has the two fields:

```rust
/// Image. Accepts image/*. `None` where the asset it linked is gone.
pub image: Option<runtime::Asset>,
/// Downloads. Accepts application/pdf.
pub downloads: Vec<runtime::Asset>,
```

Delivery embeds an asset in the entry that links it: its URLs, title, alt text, focal point,
and the file's media type, size, and dimensions. So a post read with
`coho.blog_post.by_slug()` already holds everything the page needs, with no request per
image. An image is `None` when the asset it linked was deleted, and a deleted download is
left out of the list.

## 5. Meet the helpers

`coho_delivery::html` has two helpers that write HTML. `Img` shows an image resized by Coho's
CDN, and `FileLink` links to a file. They build their URLs from the embedded asset, so they
need no request and no credential.

A template uses the names its struct's file has in scope. In `src/pages.rs`, replace the line
`use coho_delivery::{DeliveryError, Entry};` with this, which brings in both helpers, and
`Fit`, which says how an image is cropped:

```rust
use coho_delivery::{
    DeliveryError, Entry, Fit,
    html::{FileLink, Img},
};
```

The compiler warns that the new names are unused until the next steps use them.

## 6. Show a thumbnail in the post list

Open `templates/card.html`, and add the thumbnail as the first thing in the `<article>`,
above the date:

```html
{% if let Some(image) = &post.image %}
    {{ Img::new().size(160, 120).fit(Fit::Fill).class("thumbnail").html(image)|safe }}
{% endif %}
```

Stop the site, run it again, and each post in the list has its image beside it, 160 by 120.

- **`|safe`** is there because `Img` writes HTML, and has already escaped what goes in it.
  Without it, the page shows the tag as text.
- **`fit(Fit::Fill)`** crops the image to exactly that shape, centred on its focal point.
  Without it, the image keeps its own shape, scaled to the width. The others are `Scale`,
  `Crop`, `Thumb`, and `Pad`.
- **The CDN does the resizing.** The `<img>` it writes asks for a 160 pixel wide image, and a
  320 pixel one for high-density screens, in AVIF or WebP when the browser takes them.
- **Alt text comes from the asset.** Call `.alt("…")` to override it, or `.alt("")` for a
  purely decorative image.
- **A post with no image** has no `<img>`, and its card keeps its old layout.
- **Any other attribute** goes on the `<img>` with `.attribute(name, value)`.

The starter's stylesheet places `.thumbnail` on the right of the card.

## 7. Add a wide image to the post

Open `templates/post.html`, and add the image at the top of the `<header>`, above the title:

```html
{% if let Some(image) = &post.image %}
    {{ Img::new().size(800, 200).fit(Fit::Fill).class("hero").attribute("loading", "eager").html(image)|safe }}
{% endif %}
```

The post now opens with a band across the top, 800 by 200, cropped from the image around
its focal point: the roundabout's central island, and the culvert's pipe. It loads straight
away, with `loading` set to `eager`, because it is at the top of the page; images further
down load as they scroll into view. On a narrow screen, the stylesheet scales it to fit.

## 8. List the downloads

In the same file, add a list of the post's downloads after the author's box, before
**Related posts**:

```html
{% if !post.downloads.is_empty() %}
    <section class="downloads">
        <h2>Downloads</h2>
        <ul>
            {% for file in &post.downloads %}
                <li>{{ FileLink::new().html(file)|safe }}</li>
            {% endfor %}
        </ul>
    </section>
{% endif %}
```

Run the site again. The roundabout post now lists **How a roundabout works**. The link's
text is the asset's title. `.text("…")` replaces it, and a file with no title shows its
filename. The link asks the CDN to send the file as a download, under its own name. Call
`.opens()` to open it in the browser instead. The Elm Street post has no downloads, so it has
no **Downloads** section.

## 9. Check the result

Open http://localhost:3000. Both posts have a thumbnail. Open each post: it starts with its
wide image, and the roundabout post lists its guide under **Downloads**.

The URLs are the CDN's, built from the asset. Your browser's developer tools show the hero's
`src`, something like:

```
https://assets.coho-cms.com/<project-id>/i/<hash>/roundabout.png?w=800&h=200&fit=fill&fm=auto&fx=0.5&fy=0.52
```

`w` and `h` are the size, `fit=fill` the crop, `fm=auto` the format, and `fx`/`fy` the focal
point. The CDN caches each size it makes. The same URLs are on the asset itself, as
`image.image(Resize::new().width(800))`, `image.srcset(…)`, and `file.download()`, for
anywhere a helper does not fit, such as a CSS background or a social card.

## 10. Update the culvert image

The culvert's focal point, 0.5,0.6, is too far down: the crop cuts off the top of the pipe.
Move it to the centre of the image. From `cli-axum-blog`:

```bash
coho asset put culvert --focal 0.5,0.5
```

Then refresh the page. The new focal point is in the asset the next time the page reads the
post, and the CDN makes the new crop on its first request.

## If something goes wrong

- **`asset upload` says `ASSET_TYPE_NOT_ALLOWED`:** Coho stores images, video, audio and
  PDF. The media type comes from the file's contents, not its name.
- **`type put` says the type exists:** pass `--if-match` with the ETag from
  `coho type get blogPost`. With `VERSION_CONFLICT`, the type changed since you read it:
  read it again.
- **`type put` fails with `SCHEMA_INVALID` naming `accept`:** each value must be a media type
  Coho stores, such as `application/pdf`, or `image/*`, `video/*` or `audio/*`. `image/jpg`
  is a common typo for `image/jpeg`.
- **`entry put` says `ASSET_NOT_FOUND`:** no asset on the ref has that slug. Check the
  slugs with `coho asset list`.
- **`entry put` fails with `VALIDATION_FAILED`:** the asset's media type is not one the field
  accepts, such as the PDF linked as the `image`.
- **`--set image=@roundabout` is stored as the text `@roundabout`:** the type change in
  step 2 has not been saved. Check `coho type get blogPost`.
- **``no field `image` on type``:** the types were generated before the content type changed.
  Run step 4 again.
- **``failed to resolve: use of undeclared type `Img` ``, or `Fit`, or `FileLink`:** the `use`
  line from step 5 is not in `src/pages.rs`.
- **The page shows `<img …>` as text:** the template is missing `|safe` after `html(…)`.
- **No thumbnail, and no error:** check that the post links an image (`coho entry get
  @elm-street-drainage`), that the types are regenerated (step 4), and that the site was run again.

Next: [Reference repeaters and inline repeaters](05_REFERENCE_AND_INLINE_REPEATERS.md).
