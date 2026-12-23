package main

import (
	"cmp"
	"errors"
	"net/http"

	coho "github.com/coho-cms/coho-delivery-sdk-go"
	"github.com/gin-gonic/gin"

	"blog-site/internal/content"
)

// latest is how many posts the home page shows.
const latest = 20

// blog is the site's pages. They share one Coho client, which is safe to use from many
// requests at once.
type blog struct {
	coho *content.Client
}

// newRouter is the site: its pages, and the content they read.
func newRouter(client *content.Client) *gin.Engine {
	router := gin.Default()
	// Nothing here reads the visitor's address, so no proxy is trusted to say what it is.
	_ = router.SetTrustedProxies(nil)

	router.SetFuncMap(templateFuncs())
	router.LoadHTMLGlob("templates/*.html")
	router.Static("/static", "static")

	pages := &blog{coho: client}
	router.GET("/", pages.index)
	router.GET("/posts/:slug", pages.show)
	router.NoRoute(notFound)
	return router
}

// index is the home page: the latest posts, newest first.
func (b *blog) index(c *gin.Context) {
	// Depth 1 follows each post's links one step, so a card can name its author.
	posts, err := b.coho.BlogPost.List(c.Request.Context(),
		coho.Order("-publishedAt"), coho.Limit(latest), coho.Depth(1))
	if err != nil {
		failed(c, err)
		return
	}
	c.HTML(http.StatusOK, "index.html", gin.H{"Posts": posts.Items})
}

// show is a post, with its author, its tags, and its related posts.
func (b *blog) show(c *gin.Context) {
	post, err := b.coho.BlogPost.BySlug(c.Request.Context(), c.Param("slug"), coho.Depth(1))
	if errors.Is(err, coho.ErrNotFound) {
		notFound(c)
		return
	}
	if err != nil {
		failed(c, err)
		return
	}
	c.HTML(http.StatusOK, "post.html", gin.H{
		"Post":        post,
		"Title":       post.Title,
		"Description": cmp.Or(post.SeoDescription, post.Summary),
	})
}

// notFound is what an unknown address shows.
func notFound(c *gin.Context) {
	c.HTML(http.StatusNotFound, "error.html", gin.H{
		"Title":   "Not found",
		"Message": "There is nothing at this address.",
	})
}

// failed is what a page shows when its content could not be read. The visitor is told only
// that. What Coho said goes to the log, through Gin's logger.
func failed(c *gin.Context, err error) {
	_ = c.Error(err)
	c.HTML(http.StatusBadGateway, "error.html", gin.H{
		"Title":   "Something went wrong",
		"Message": "This page could not be shown: its content could not be read.",
	})
}
