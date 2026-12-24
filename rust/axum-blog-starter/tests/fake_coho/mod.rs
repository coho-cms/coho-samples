//! Coho, for a test: it answers the blog's reads from `content.json`, as Coho would, without
//! a network. Given to the Coho client as its transport, it is what the client reads through.

use std::sync::{Arc, Mutex};

use axum::http::{Request, Response};
use coho_delivery::{Transport, TransportFuture};
use serde_json::{Map, Value, json};

/// The fields that link other entries.
const LINKS: [&str; 3] = ["author", "tags", "related"];

#[derive(Clone)]
pub struct FakeCoho {
    entries: Vec<Value>,
    /// Set to answer every request with this status, as when a token is wrong.
    pub fail_with: Option<u16>,
    requests: Arc<Mutex<Vec<String>>>,
}

impl FakeCoho {
    pub fn new() -> Self {
        Self {
            entries: serde_json::from_str(include_str!("content.json")).unwrap(),
            fail_with: None,
            requests: Arc::default(),
        }
    }

    /// The path and query of each request made.
    pub fn requests(&self) -> Vec<String> {
        self.requests.lock().unwrap().clone()
    }

    fn answer(&self, path: &str, query: &str) -> (u16, Value) {
        if let Some(status) = self.fail_with {
            return problem(status, "UNAUTHENTICATED", "The token is not valid");
        }
        let asked = |name: &str| {
            let mut pairs = query.split('&').filter_map(|pair| pair.split_once('='));
            pairs.find(|(key, _)| *key == name).map(|(_, value)| value)
        };
        let depth = asked("depth").map_or(0, |depth| depth.parse().unwrap());

        if let Some((_, slug)) = path.split_once("/entries-by-slug/") {
            return match self.entries.iter().find(|entry| entry["slug"] == slug) {
                Some(entry) => (200, self.graph(vec![entry["id"].clone()], depth)),
                None => problem(404, "ENTRY_NOT_FOUND", "No entry has that slug"),
            };
        }
        if path.ends_with("/entries") {
            let mut found: Vec<&Value> = self.entries.iter().collect();
            found.retain(|entry| entry["type"].as_str() == asked("type"));
            // Newest first, as the blog asks for them.
            found.sort_by_key(|entry| entry["fields"]["publishedAt"].to_string());
            let roots = found.iter().rev().map(|entry| entry["id"].clone());
            return (200, self.graph(roots.collect(), depth));
        }
        problem(404, "NOT_FOUND", "No such route")
    }

    /// The entries with these ids, and what they link to, as far as the depth reaches.
    fn graph(&self, roots: Vec<Value>, depth: u32) -> Value {
        let mut entries = Map::new();
        let mut unresolved = Map::new();
        let mut level = roots.clone();
        for at in 0..=depth {
            let mut next = Vec::new();
            for id in level {
                let entry = self.entries.iter().find(|entry| entry["id"] == id);
                let Some(entry) = entry else {
                    unresolved.insert(id.as_str().unwrap().to_owned(), json!("absent"));
                    continue;
                };
                entries.insert(id.as_str().unwrap().to_owned(), entry.clone());
                for field in LINKS {
                    match &entry["fields"][field] {
                        Value::Array(ids) => next.extend(ids.clone()),
                        Value::Null => {}
                        id => next.push(id.clone()),
                    }
                }
            }
            next.retain(|id| !entries.contains_key(id.as_str().unwrap()));
            if at == depth {
                for id in &next {
                    unresolved.insert(id.as_str().unwrap().to_owned(), json!("depth"));
                }
            }
            level = next;
        }
        json!({"roots": roots, "entries": entries, "unresolved": unresolved, "hasMore": false})
    }
}

impl Transport for FakeCoho {
    fn send(&self, request: Request<()>) -> TransportFuture<'_> {
        let uri = request.uri();
        self.requests.lock().unwrap().push(uri.to_string());
        let (status, body) = self.answer(uri.path(), uri.query().unwrap_or_default());
        let response = Response::builder()
            .status(status)
            .header("content-type", "application/json")
            .body(body.to_string().into_bytes())
            .unwrap();
        Box::pin(async move { Ok(response) })
    }
}

fn problem(status: u16, code: &str, detail: &str) -> (u16, Value) {
    let body = json!({"code": code, "title": detail, "status": status, "detail": detail});
    (status, body)
}
