package provider

import (
	"context"
	"encoding/json"
	"fmt"
	"net/http"
	"strconv"
	"time"
)

type BinanceProvider struct {
	client  *http.Client
	baseURL string
}

func NewBinanceProvider() *BinanceProvider {
	return &BinanceProvider{
		client:  &http.Client{Timeout: time.Second * 5},
		baseURL: "https://api.binance.com",
	}
}

type BinanceTicker struct {
	Symbol string `json:"symbol"`
	Price  string `json:"price"`
}

func (b *BinanceProvider) GetRates(ctx context.Context, symbols []string) (Rates, error) {
	url := fmt.Sprintf("%s/api/v3/ticker/price?symbols=[%%22BTCUSDT%%22,%%22ETHUSDT%%22]", b.baseURL)

	req, err := http.NewRequestWithContext(ctx, http.MethodGet, url, nil)

	if err != nil {
		return nil, fmt.Errorf("binance req create failed: %w", err)
	}

	resp, err := b.client.Do(req)

	if err != nil {
		return nil, fmt.Errorf("binance api call failed: %w", err)
	}

	defer resp.Body.Close()

	if resp.StatusCode != http.StatusOK {
		return nil, fmt.Errorf("binance bad status: %d", resp.StatusCode)
	}

	var tickers []BinanceTicker

	if err := json.NewDecoder(resp.Body).Decode(&tickers); err != nil {
		return nil, fmt.Errorf("binance decode failed: %w", err)
	}

	result := make(Rates)
	for _, t := range tickers {
		price, err := strconv.ParseFloat(t.Price, 64)
		if err != nil {
			continue
		}
		if t.Symbol == "BTCUSDT" {
			result["BTC"] = price
		}
		if t.Symbol == "ETHUSDT" {
			result["ETH"] = price
		}
	}

	// Стабильный курс для USDT
	result["USDT"] = 1.0

	return result, nil

}
