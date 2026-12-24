//! The blog: its content, its pages, and the client that reads one for the other.

pub mod content;
pub mod pages;
pub mod site;

use coho_delivery::{ConfigError, ContentConfig};
use content::Coho;

/// The Coho client, from the `COHO_*` values in the environment, or in `.env` beside
/// `Cargo.toml`. A value in the environment wins, so one run can read another branch.
pub fn coho() -> Result<Coho, ConfigError> {
    // A deployed site has no .env: its host sets the environment.
    dotenvy::dotenv().ok();
    Ok(Coho::new(ContentConfig::from_env()?))
}
