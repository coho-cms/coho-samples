package main

import (
	"net/http"
	"net/http/httptest"
	"strings"
	"testing"

	coho "github.com/coho-cms/coho-delivery-sdk-go"
	"github.com/gin-gonic/gin"

	"blog-site/internal/content"
)

// The blog's pages, read from a Coho that is not there: see fakecoho_test.go.

func TestMain(m *testing.M) {
	gin.SetMode(gin.TestMode)
	m.Run()
}

// get asks the site for a page. A page that a mistake in a template cut short fails the
// test, and the line Gin logs for it, above, says which template and where.
func get(t *testing.T, fake *fakeCoho, path string) (int, string) {
	t.Helper()
	config := coho.Config{Endpoint: coho.Mounted("https://coho.test", ""), Ref: "dev"}
	client := content.New(config, coho.WithHTTPClient(&http.Client{Transport: fake}))
	response := httptest.NewRecorder()
	newRouter(client).ServeHTTP(response, httptest.NewRequest(http.MethodGet, path, nil))
	body := response.Body.String()
	if !strings.HasSuffix(strings.TrimSpace(body), "</html>") {
		t.Fatalf("%s was cut short by an error in its template", path)
	}
	return response.Code, body
}

func contains(t *testing.T, body string, wanted ...string) {
	t.Helper()
	for _, each := range wanted {
		if !strings.Contains(body, each) {
			t.Errorf("the page has no %s", each)
		}
	}
}

func TestTheHomePageListsTheLatestPostsNewestFirst(t *testing.T) {
	fake := newFakeCoho(t)
	status, body := get(t, fake, "/")
	if status != http.StatusOK {
		t.Fatalf("status %d", status)
	}
	contains(t, body, "<title>Field notes</title>", "October 1, 2026", "Ana Reyes", "Featured",
		`<a href="/posts/inspecting-a-truss-bridge">Inspecting a truss bridge</a>`)
	if strings.Index(body, "Inspecting a truss bridge") > strings.Index(body, "Reading a load rating") {
		t.Error("the older post is first")
	}
	if len(fake.requests) != 1 || !strings.Contains(fake.requests[0], "order=-publishedAt") {
		t.Errorf("asked Coho for %v", fake.requests)
	}
}

func TestAPostShowsItsAuthorItsTagsAndItsRelatedPosts(t *testing.T) {
	status, body := get(t, newFakeCoho(t), "/posts/inspecting-a-truss-bridge")
	if status != http.StatusOK {
		t.Fatalf("status %d", status)
	}
	contains(t, body, "<title>Inspecting a truss bridge · Field notes</title>",
		`content="A field guide to truss bridge inspection."`, "6 min read", "<li>Bridges</li>", "<li>Inspection</li>",
		"Principal engineer", "<strong>twenty years</strong>",
		`<a href="/posts/reading-a-load-rating">Reading a load rating</a>`)
}

func TestAPostsBodyIsMarkdownAndHTMLTypedIntoItIsLeftOut(t *testing.T) {
	_, body := get(t, newFakeCoho(t), "/posts/inspecting-a-truss-bridge")
	contains(t, body, "<h2>Start at the bearings</h2>")
	if strings.Contains(body, "<script>") {
		t.Error("a script an author typed is on the page")
	}
}

func TestAPostsLayoutReachesThePage(t *testing.T) {
	_, body := get(t, newFakeCoho(t), "/posts/reading-a-load-rating")
	contains(t, body, `data-layout="wide"`)
}

func TestWhatIsNotAPostIsNotFound(t *testing.T) {
	for _, path := range []string{"/posts/nope", "/posts/ana-reyes", "/nowhere"} {
		status, body := get(t, newFakeCoho(t), path)
		if status != http.StatusNotFound {
			t.Errorf("%s: status %d", path, status)
		}
		contains(t, body, "There is nothing at this address.")
	}
}

func TestARefusalFromCohoIsABadGatewayThatSaysNoMore(t *testing.T) {
	fake := newFakeCoho(t)
	fake.failWith = http.StatusUnauthorized
	status, body := get(t, fake, "/")
	if status != http.StatusBadGateway {
		t.Errorf("status %d", status)
	}
	contains(t, body, "its content could not be read")
	if strings.Contains(body, "UNAUTHENTICATED") {
		t.Error("the page repeats what Coho said")
	}
}
