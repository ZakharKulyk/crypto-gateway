package provider

import (
	"context"
	"net/http"
	"net/http/httptest"
	"testing"
)

func TestCoinGeckoProvider_GetRates(t *testing.T) {
	t.Run("success_response", func(t *testing.T) {
		server := httptest.NewServer(http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
			w.Header().Set("Content-Type", "application/json")
			w.WriteHeader(http.StatusOK)
			_, _ = w.Write([]byte(`{
				"bitcoin": {"usd": 64800.25},
				"ethereum": {"usd": 3150.10},
				"tether": {"usd": 1.0002}
			}`))
		}))
		defer server.Close()

		p := &CoinGeckoProvider{
			client:  server.Client(),
			baseURL: server.URL,
		}

		rates, err := p.GetRates(context.Background(), []string{"BTC", "ETH", "USDT"})
		if err != nil {
			t.Fatalf("expected no error, got %v", err)
		}

		if rates["BTC"] != 64800.25 {
			t.Errorf("expected BTC to be 64800.25, got %f", rates["BTC"])
		}
		if rates["ETH"] != 3150.10 {
			t.Errorf("expected ETH to be 3150.10, got %f", rates["ETH"])
		}
		if rates["USDT"] != 1.0002 {
			t.Errorf("expected USDT to be 1.0002, got %f", rates["USDT"])
		}
	})
}
