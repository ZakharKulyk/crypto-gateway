package main

import (
	"fmt"
	"net/http"
)

func main() {
	fmt.Println("Starting go-rates service on port 8080...")

	http.HandleFunc("/api/v1/rates", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")
		w.Write([]byte(`{"status": "skeleton works"}`))
	})

	if err := http.ListenAndServe(":8080", nil); err != nil {
		panic(err)
	}
}
