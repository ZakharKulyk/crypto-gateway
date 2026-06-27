package provider

import (
	"context"
	"encoding/json"
	"fmt"
	"net/http"
	"time"
)

type CoinGeckoProvider struct {
	client  *http.Client
	baseURL string
}

func NewCoinGeckoProvider() *CoinGeckoProvider {
	return &CoinGeckoProvider{
		client: &http.Client{
			Timeout: 5 * time.Second,
		},
		baseURL: "https://api.coingecko.com",
	}
}

type CoinGeckoResponse map[string]map[string]float64

func (c *CoinGeckoProvider) GetRates(ctx context.Context, symbols []string) (Rates, error) {
	url := fmt.Sprintf("%s/api/v3/simple/price?ids=bitcoin,ethereum,tether&vs_currencies=usd", c.baseURL)

	req, err := http.NewRequestWithContext(ctx, http.MethodGet, url, nil)
	if err != nil {
		return nil, err
	}

	resp, err := c.client.Do(req)
	if err != nil {
		return nil, fmt.Errorf("coingecko api call failed: %w", err)
	}
	defer resp.Body.Close()

	if resp.StatusCode != http.StatusOK {
		return nil, fmt.Errorf("coingecko bad status: %d", resp.StatusCode)
	}

	var data CoinGeckoResponse
	if err := json.NewDecoder(resp.Body).Decode(&data); err != nil {
		return nil, err
	}

	result := Rates{
		"BTC":  data["bitcoin"]["usd"],
		"ETH":  data["ethereum"]["usd"],
		"USDT": data["tether"]["usd"],
	}

	return result, nil
}
