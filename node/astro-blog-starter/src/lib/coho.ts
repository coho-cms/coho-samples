import { getSecret } from 'astro:env/server';
import { configFromEnv } from '@coho-cms/delivery';
import { createCoho, type BlogPost } from '../coho/index.ts';

/**
 * The site's Coho client.
 *
 * What it reads, and with which credential, comes from the environment, not the code:
 * with a preview token it reads dev or a branch, live; with a delivery key, released
 * content. getSecret reads .env, and any variable set where the site is built. Never give
 * these a PUBLIC_ prefix, which would put them in the browser.
 */
export const coho = createCoho(configFromEnv({
    COHO_URL: getSecret('COHO_URL'),
    COHO_ACCOUNT: getSecret('COHO_ACCOUNT'),
    COHO_PREVIEW_TOKEN: getSecret('COHO_PREVIEW_TOKEN'),
    COHO_DELIVERY_URL: getSecret('COHO_DELIVERY_URL'),
    COHO_DELIVERY_KEY: getSecret('COHO_DELIVERY_KEY'),
    COHO_PROJECT: getSecret('COHO_PROJECT'),
    COHO_REF: getSecret('COHO_REF'),
    COHO_LOCALE: getSecret('COHO_LOCALE'),
}));

/** The most entries Coho returns in one list. */
const pageSize = 100;

/**
 * Every post, newest first. Coho returns a list a page at a time, and a static site needs
 * all of them: a post left out here would have no page.
 *
 * depth: 1 brings each post's author and tags in the same request.
 */
export async function allPosts(): Promise<BlogPost[]>
{
    const posts: BlogPost[] = [];
    for (let offset = 0; ; offset += pageSize)
    {
        const page = await coho.blogPost.list({ order: '-publishedAt', depth: 1, limit: pageSize, offset });
        posts.push(...page.items);
        if (!page.hasMore) return posts;
    }
}
