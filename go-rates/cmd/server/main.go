package main

import (
	"context"
	"encoding/json"
	"log"
	"net/http"
	"os"
	"os/signal"
	"ratesService/internal/provider"
	"ratesService/internal/repository"
	"ratesService/internal/service"
	"syscall"
	"time"
)

func main() {
	log.Println("Initializing go-rates microservice...")

	ctx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
	defer stop()

	ratesRepo := repository.NewMemoryRatesRepository()

	binanceProd := provider.NewBinanceProvider()
	geckoProd := provider.NewCoinGeckoProvider()

	ratesService := service.NewRatesService(ratesRepo, binanceProd, geckoProd)

	go ratesService.StartUpdater(ctx, 15*time.Second)

	http.HandleFunc("/api/v1/rates", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")

		response, err := ratesService.GetRates(r.Context())
		if err != nil {
			w.WriteHeader(http.StatusInternalServerError)
			_, _ = w.Write([]byte(`{"error": "failed to get rates"}`))
			return
		}

		if response.BTC.USD == 0 {
			w.WriteHeader(http.StatusServiceUnavailable)
			_, _ = w.Write([]byte(`{"message": "Rates are seating up, try again in a few seconds"}`))
			return
		}

		w.WriteHeader(http.StatusOK)
		_ = json.NewEncoder(w).Encode(response)
	})

	port := "8080"
	server := &http.Server{Addr: ":" + port}

	go func() {
		log.Printf("HTTP Server is listening on port %s", port)
		if err := server.ListenAndServe(); err != nil && err != http.ErrServerClosed {
			log.Fatalf("HTTP server failed: %v", err)
		}
	}()

	<-ctx.Done()
	log.Println("Shutting down gracefully...")

	shutdownCtx, cancel := context.WithTimeout(context.Background(), 5*time.Second)
	defer cancel()
	if err := server.Shutdown(shutdownCtx); err != nil {
		log.Fatalf("Server forced to shutdown: %v", err)
	}

	log.Println("go-rates service stopped completely.")
}
