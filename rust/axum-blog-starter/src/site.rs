//! The site's name, its locale, how dates look, and markdown as HTML. The templates use it as
//! `site`.

use std::env;

use coho_delivery::{DateTime, Utc};
use pulldown_cmark::{Event, Parser, html};

/// The site's name, shown in the header and in every page's title.
pub const NAME: &str = "Field notes";

/// What a page says about itself when its content does not.
pub const DESCRIPTION: &str = "Notes from our work, published with Coho.";

/// The locale the content is read in, for the page's language.
pub fn locale() -> String {
    env::var("COHO_LOCALE").unwrap_or_else(|_| "en-US".to_owned())
}

/// A date such as `October 1, 2026`.
pub fn date(date: &DateTime<Utc>) -> String {
    date.format("%B %-d, %Y").to_string()
}

/// A markdown field, such as a post's body, as HTML. Any HTML an author typed into it is
/// shown as text, not run.
pub fn markdown(text: &str) -> String {
    let events = Parser::new(text).map(|event| match event {
        Event::Html(html) | Event::InlineHtml(html) => Event::Text(html),
        event => event,
    });
    let mut out = String::new();
    html::push_html(&mut out, events);
    out
}
