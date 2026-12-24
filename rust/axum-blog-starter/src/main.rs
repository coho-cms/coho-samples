use std::{env, error::Error};

use blog_site::{coho, pages};
use tokio::net::TcpListener;
use tracing_subscriber::EnvFilter;

#[tokio::main]
async fn main() -> Result<(), Box<dyn Error>> {
    let filter = EnvFilter::try_from_default_env().unwrap_or_else(|_| EnvFilter::new("info"));
    tracing_subscriber::fmt().with_env_filter(filter).init();

    let app = pages::routes(coho()?);
    let port = env::var("PORT").unwrap_or_else(|_| "3000".to_owned());
    let listener = TcpListener::bind(format!("0.0.0.0:{port}"))
        .await
        .inspect_err(|_| {
            tracing::error!("Cannot listen on port {port}. Set another as PORT in .env.");
        })?;
    tracing::info!("The blog is at http://localhost:{port}");
    axum::serve(listener, app).await?;
    Ok(())
}
