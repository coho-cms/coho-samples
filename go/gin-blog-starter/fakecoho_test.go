package main

import (
	"cmp"
	"encoding/json"
	"io"
	"net/http"
	"os"
	"slices"
	"strconv"
	"strings"
	"testing"
)

// fakeCoho is Coho, for a test: it answers the blog's reads from testdata/content.json, as
// Coho would, without a network. The Coho client reads through it as its HTTP transport.
type fakeCoho struct {
	entries map[string]fakeEntry

	// requests is the path and query of each request made.
	requests []string
	// failWith answers every request with this status, as when a token is wrong.
	failWith int
}

type fakeEntry struct {
	ID     string         `json:"id"`
	Slug   string         `json:"slug"`
	Type   string         `json:"type"`
	Locale string         `json:"locale,omitempty"`
	Fields map[string]any `json:"fields"`
}

func newFakeCoho(t *testing.T) *fakeCoho {
	t.Helper()
	file, err := os.ReadFile("testdata/content.json")
	if err != nil {
		t.Fatal(err)
	}
	fake := &fakeCoho{}
	if err := json.Unmarshal(file, &fake.entries); err != nil {
		t.Fatal(err)
	}
	return fake
}

func (f *fakeCoho) RoundTrip(request *http.Request) (*http.Response, error) {
	f.requests = append(f.requests, request.URL.RequestURI())
	if f.failWith != 0 {
		return problem(f.failWith, "UNAUTHENTICATED", "The token is not valid"), nil
	}

	query := request.URL.Query()
	depth, _ := strconv.Atoi(query.Get("depth"))
	if _, slug, found := strings.Cut(request.URL.Path, "/entries-by-slug/"); found {
		for _, entry := range f.entries {
			if entry.Slug == slug {
				return answer(http.StatusOK, f.graph([]string{entry.ID}, depth)), nil
			}
		}
		return problem(http.StatusNotFound, "ENTRY_NOT_FOUND", "No entry with slug "+slug), nil
	}

	var posts []fakeEntry
	for _, entry := range f.entries {
		if entry.Type == query.Get("type") {
			posts = append(posts, entry)
		}
	}
	// Newest first, as the blog asks for them.
	slices.SortFunc(posts, func(a, b fakeEntry) int {
		return cmp.Compare(b.Fields["publishedAt"].(string), a.Fields["publishedAt"].(string))
	})
	var roots []string
	for _, post := range posts {
		roots = append(roots, post.ID)
	}
	return answer(http.StatusOK, f.graph(roots, depth)), nil
}

// graph is the entries with these ids, and what they link to, as far as depth reaches.
func (f *fakeCoho) graph(roots []string, depth int) map[string]any {
	entries, unresolved := map[string]fakeEntry{}, map[string]string{}
	level := roots
	for at := 0; len(level) > 0; at++ {
		for _, id := range level {
			entries[id] = f.entries[id]
		}
		var next []string
		for _, id := range level {
			for _, target := range links(f.entries[id]) {
				_, exists := f.entries[target]
				_, here := entries[target]
				switch {
				case here:
				case !exists:
					unresolved[target] = "absent"
				case at >= depth:
					unresolved[target] = "depth"
				default:
					next = append(next, target)
				}
			}
		}
		level = next
	}
	return map[string]any{"roots": roots, "entries": entries, "unresolved": unresolved, "hasMore": false}
}

// links is the ids an entry's reference fields hold.
func links(entry fakeEntry) []string {
	var ids []string
	for _, field := range []string{"author", "tags", "related"} {
		switch value := entry.Fields[field].(type) {
		case string:
			ids = append(ids, value)
		case []any:
			for _, id := range value {
				ids = append(ids, id.(string))
			}
		}
	}
	return ids
}

func answer(status int, body any) *http.Response {
	written, err := json.Marshal(body)
	if err != nil {
		panic(err)
	}
	return &http.Response{
		StatusCode: status,
		Header:     http.Header{"Content-Type": {"application/json"}},
		Body:       io.NopCloser(strings.NewReader(string(written))),
	}
}

func problem(status int, code, detail string) *http.Response {
	response := answer(status, map[string]any{"code": code, "title": detail, "status": status, "detail": detail})
	response.Header.Set("Content-Type", "application/problem+json")
	return response
}
