// A blog that reads its posts from Coho, with Gin.
package main

import (
	"log"
	"os"

	coho "github.com/coho-cms/coho-delivery-sdk-go"
	"github.com/joho/godotenv"

	"blog-site/internal/content"
)

// "go generate" reads the content model again, and rewrites internal/content from it.
//go:generate go tool coho-codegen pull
//go:generate go tool coho-codegen generate

func main() {
	// The settings in .env, except those already in the environment. A deployed site has no
	// .env: its host sets the variables.
	_ = godotenv.Load()

	config, err := coho.ConfigFromEnv(os.Getenv)
	if err != nil {
		log.Fatal(err)
	}

	// On your computer only you can reach the site. A host says which port to serve on.
	address := "localhost:8080"
	if port := os.Getenv("PORT"); port != "" {
		address = ":" + port
	}
	log.Printf("Serving content from %s on http://%s", config.Ref, address)
	log.Fatal(newRouter(content.New(config)).Run(address))
}
