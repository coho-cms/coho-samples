//! The blog's two pages, and what an unknown address or a failed read shows instead.

use askama::Template;
use axum::{
    Router,
    extract::{Path, State},
    http::{StatusCode, header},
    response::{Html, IntoResponse, Response},
    routing::get,
};
use coho_delivery::{DeliveryError, Entry};

use crate::{
    content::{BlogPost, Coho},
    site,
};

/// How many posts the home page shows.
const LATEST: u32 = 20;

/// The site's addresses. Every handler gets a clone of the one Coho client, and the clones
/// share its cache.
pub fn routes(coho: Coho) -> Router {
    Router::new()
        .route("/", get(index))
        .route("/posts/{slug}", get(show))
        .route("/site.css", get(styles))
        .fallback(|| async { PageError::NotFound })
        .with_state(coho)
}

/* PAGES */
/* PAGES */
/* PAGES */

/// The home page: the latest posts, newest first.
#[derive(Template)]
#[template(path = "index.html")]
struct IndexPage {
    posts: Vec<Entry<BlogPost>>,
}

async fn index(State(coho): State<Coho>) -> Result<Html<String>, PageError> {
    // Depth 1 follows each post's links one step, so a card can name its author.
    let posts = coho
        .blog_post
        .list()
        .order("-publishedAt")
        .limit(LATEST)
        .depth(1)
        .await?;
    let page = IndexPage { posts: posts.items };
    Ok(Html(page.render()?))
}

/// A post, with its author, its tags, and its related posts.
#[derive(Template)]
#[template(path = "post.html")]
struct PostPage {
    post: Entry<BlogPost>,
}

async fn show(
    State(coho): State<Coho>,
    Path(slug): Path<String>,
) -> Result<Html<String>, PageError> {
    let post = coho
        .blog_post
        .by_slug(slug)
        .depth(1)
        .await?
        .ok_or(PageError::NotFound)?;
    let page = PostPage { post };
    Ok(Html(page.render()?))
}

/// The styles, built into the program with the templates, so it is one file to deploy.
async fn styles() -> impl IntoResponse {
    let css = include_str!("../static/site.css");
    ([(header::CONTENT_TYPE, "text/css; charset=utf-8")], css)
}

/* ERRORS */
/* ERRORS */
/* ERRORS */

/// Why there is no page to show.
enum PageError {
    /// There is nothing at the address.
    NotFound,
    /// Coho could not be read, such as when a token is wrong.
    Coho(DeliveryError),
    /// A template failed.
    Template(askama::Error),
}

impl From<DeliveryError> for PageError {
    fn from(error: DeliveryError) -> Self {
        Self::Coho(error)
    }
}

impl From<askama::Error> for PageError {
    fn from(error: askama::Error) -> Self {
        Self::Template(error)
    }
}

#[derive(Template)]
#[template(path = "error.html")]
struct ErrorPage {
    heading: &'static str,
    message: &'static str,
}

impl IntoResponse for PageError {
    /// The visitor's page says little. What went wrong is in the log.
    fn into_response(self) -> Response {
        let (status, heading, message) = match self {
            Self::NotFound => (
                StatusCode::NOT_FOUND,
                "Not found",
                "There is nothing at this address.",
            ),
            Self::Coho(error) => {
                tracing::error!("Coho could not be read: {error}");
                (
                    StatusCode::BAD_GATEWAY,
                    "Something went wrong",
                    "This page could not be shown: its content could not be read.",
                )
            }
            Self::Template(error) => {
                tracing::error!("A template failed: {error}");
                (
                    StatusCode::INTERNAL_SERVER_ERROR,
                    "Something went wrong",
                    "This page could not be shown.",
                )
            }
        };
        let page = ErrorPage { heading, message };
        (status, Html(page.render().unwrap_or_default())).into_response()
    }
}
