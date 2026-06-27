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

	"github.com/redis/go-redis/v9"
)

func main() {
	log.Println("Initializing go-rates microservice...")

	ctx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
	defer stop()

	redisHost := getEnv("REDIS_HOST", "localhost")
	redisPort := getEnv("REDIS_PORT", "6379")

	redisClient := redis.NewClient(&redis.Options{
		Addr: redisHost + ":" + redisPort,
	})

	pingCtx, cancelPing := context.WithTimeout(ctx, 5*time.Second)
	if err := redisClient.Ping(pingCtx).Err(); err != nil {
		cancelPing()
		log.Fatalf("Failed to connect to Redis at %s:%s: %v", redisHost, redisPort, err)
	}
	cancelPing()
	log.Printf("Connected to Redis at %s:%s", redisHost, redisPort)

	ratesRepo := repository.NewRedisRatesRepository(redisClient)

	binanceProd := provider.NewBinanceProvider()
	geckoProd := provider.NewCoinGeckoProvider()

	ratesService := service.NewRatesService(ratesRepo, binanceProd, geckoProd)

	const updateInterval = 30 * time.Second
	go ratesService.StartUpdater(ctx, updateInterval)

	http.HandleFunc("/api/v1/rates", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")

		response, err := ratesService.GetRates(r.Context())
		if err != nil {
			w.WriteHeader(http.StatusInternalServerError)
			_, _ = w.Write([]byte(`{"error": "failed to get rates"}`))
			return
		}

		if !response.HasAllRates() {
			w.WriteHeader(http.StatusServiceUnavailable)
			_, _ = w.Write([]byte(`{"message": "Rates are warming up, try again in a few seconds"}`))
			return
		}

		if !response.IsFresh(time.Now()) {
			w.WriteHeader(http.StatusServiceUnavailable)
			_, _ = w.Write([]byte(`{"message": "Rates are stale, the background updater may be down"}`))
			return
		}

		w.WriteHeader(http.StatusOK)
		_ = json.NewEncoder(w).Encode(response)
	})

	port := getEnv("PORT", "8080")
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

	if err := redisClient.Close(); err != nil {
		log.Printf("Error closing Redis client: %v", err)
	}

	log.Println("go-rates service stopped completely.")
}

func getEnv(key, fallback string) string {
	if value := os.Getenv(key); value != "" {
		return value
	}
	return fallback
}
