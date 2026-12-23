package main

import (
	"cmp"
	"html/template"
	"maps"
	"os"
	"strings"
	"time"

	"github.com/coho-cms/coho-delivery-sdk-go/cohohtml"
	"github.com/yuin/goldmark"
	"github.com/yuin/goldmark/extension"
)

// siteName is shown in the header and in every page's title.
const siteName = "Field notes"

// templateFuncs is what the templates can call, besides Go's own: Coho's cohoImage and
// cohoAssetLink, and the site's.
func templateFuncs() template.FuncMap {
	funcs := template.FuncMap{
		"siteName": func() string { return siteName },
		"locale":   locale,
		"date":     date,
		"markdown": markdown,
	}
	maps.Copy(funcs, cohohtml.Funcs())
	return funcs
}

// locale is the one the content is read in, for the page's language.
func locale() string {
	return cmp.Or(os.Getenv("COHO_LOCALE"), "en-US")
}

// date is a date such as October 1, 2026.
func date(t time.Time) string {
	return t.UTC().Format("January 2, 2006")
}

var markdownToHTML = goldmark.New(goldmark.WithExtensions(extension.GFM))

// markdown is a markdown field, such as a post's body, as HTML. Any HTML an author typed
// into it is left out, so it never runs on the page.
func markdown(text string) (template.HTML, error) {
	var out strings.Builder
	if err := markdownToHTML.Convert([]byte(text), &out); err != nil {
		return "", err
	}
	return template.HTML(out.String()), nil
}
