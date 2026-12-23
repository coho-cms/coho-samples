//! The blog's pages, read from a Coho that is not there: see `fake_coho`.

mod fake_coho;

use axum::{body::Body, http::Request};
use blog_site::{content::Coho, pages};
use coho_delivery::{ClientOptions, ContentConfig, DeliveryConfig};
use fake_coho::FakeCoho;
use http_body_util::BodyExt;
use tower::ServiceExt;

/// Asks the blog for a page, and answers with its status and its HTML.
async fn get(coho: &FakeCoho, path: &str) -> (u16, String) {
    let delivery = DeliveryConfig::released("https://delivery.test", "blog");
    let config = ContentConfig::new(delivery, "prod").with_locale("en-US");
    let options = ClientOptions::new().transport(coho.clone());
    let blog = pages::routes(Coho::with_options(config, options));

    let request = Request::get(path).body(Body::empty()).unwrap();
    let response = blog.oneshot(request).await.unwrap();
    let status = response.status().as_u16();
    let body = response.into_body().collect().await.unwrap().to_bytes();
    (status, String::from_utf8(body.to_vec()).unwrap())
}

/// Fails unless `html` has each of `parts`, in this order.
#[track_caller]
fn has(html: &str, parts: &[&str]) {
    let mut rest = html;
    for part in parts {
        let Some((_, after)) = rest.split_once(part) else {
            panic!("the page does not have {part:?} there:\n{html}");
        };
        rest = after;
    }
}

#[tokio::test]
async fn the_home_page_lists_the_latest_posts_newest_first() {
    let coho = FakeCoho::new();
    let (status, html) = get(&coho, "/").await;

    assert_eq!(status, 200);
    has(
        &html,
        &[
            "October 1, 2026",
            "Ana Reyes",
            "Featured",
            r#"/posts/inspecting-a-truss-bridge">Inspecting a truss bridge</a>"#,
            "Reading a load rating",
        ],
    );
    let requests = coho.requests();
    assert_eq!(requests.len(), 1);
    assert!(
        requests[0].contains("order=-publishedAt"),
        "{}",
        requests[0]
    );
}

#[tokio::test]
async fn a_post_shows_its_author_its_tags_and_its_related_posts() {
    let (status, html) = get(&FakeCoho::new(), "/posts/inspecting-a-truss-bridge").await;

    assert_eq!(status, 200);
    has(
        &html,
        &[
            "<title>Inspecting a truss bridge · Field notes</title>",
            r#"content="A field guide to truss bridge inspection.""#,
            "6 min read",
            "<li>Bridges</li>",
            "<li>Inspection</li>",
            "Principal engineer",
            "<strong>twenty years</strong>",
            r#"/posts/reading-a-load-rating">Reading a load rating</a>"#,
        ],
    );
}

#[tokio::test]
async fn a_posts_body_is_markdown_and_html_typed_into_it_is_not_run() {
    let (_, html) = get(&FakeCoho::new(), "/posts/inspecting-a-truss-bridge").await;

    has(&html, &["<h2>Start at the bearings</h2>", "&lt;script&gt;"]);
    assert!(!html.contains("<script>"));
}

#[tokio::test]
async fn a_posts_layout_reaches_the_page() {
    let (_, html) = get(&FakeCoho::new(), "/posts/reading-a-load-rating").await;
    has(&html, &[r#"data-layout="wide""#]);
}

#[tokio::test]
async fn an_unknown_address_is_not_found() {
    // The last is an entry, but not a post.
    for path in ["/nope", "/posts/nope", "/posts/ana-reyes"] {
        let (status, html) = get(&FakeCoho::new(), path).await;
        assert_eq!(status, 404, "{path}");
        has(&html, &["There is nothing at this address."]);
    }
}

#[tokio::test]
async fn a_refusal_from_coho_is_a_bad_gateway() {
    let mut coho = FakeCoho::new();
    coho.fail_with = Some(401);
    let (status, html) = get(&coho, "/").await;

    assert_eq!(status, 502);
    has(&html, &["its content could not be read"]);
}
