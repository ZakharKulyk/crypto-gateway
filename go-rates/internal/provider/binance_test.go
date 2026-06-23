package provider

import (
	"context"
	"net/http"
	"net/http/httptest"
	"testing"
)

func TestBinanceProvider_GetRates(t *testing.T) {
	t.Run("success_response", func(t *testing.T) {
		server := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
			w.Header().Set("Content-Type", "application/json")
			w.WriteHeader(http.StatusOK)
			_, _ = w.Write([]byte(`[
				{"symbol": "BTCUSDT", "price": "65000.00"},
				{"symbol": "ETHUSDT", "price": "3200.50"}
			]`))
		}))
		defer server.Close()

		p := &BinanceProvider{
			client:  server.Client(),
			baseURL: server.URL,
		}

		rates, err := p.GetRates(context.Background(), []string{"BTC", "ETH"})
		if err != nil {
			t.Fatalf("expected no error, got %v", err)
		}

		if rates["BTC"] != 65000.0 {
			t.Errorf("expected BTC to be 65000.0, got %f", rates["BTC"])
		}
		if rates["ETH"] != 3200.50 {
			t.Errorf("expected ETH to be 3200.50, got %f", rates["ETH"])
		}
		if rates["USDT"] != 1.0 {
			t.Errorf("expected USDT to be 1.0, got %f", rates["USDT"])
		}
	})

	t.Run("bad_status_code", func(t *testing.T) {
		server := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
			w.WriteHeader(http.StatusInternalServerError)
		}))
		defer server.Close()

		p := &BinanceProvider{
			client:  server.Client(),
			baseURL: server.URL,
		}

		_, err := p.GetRates(context.Background(), []string{"BTC"})
		if err == nil {
			t.Error("expected error due to 500 status code, got nil")
		}
	})
}
