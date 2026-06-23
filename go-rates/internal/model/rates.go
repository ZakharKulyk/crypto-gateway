package model

import "time"

type CurrencyInfo struct {
	USD       float64   `json:"usd"`
	Source    string    `json:"source"`
	UpdatedAt time.Time `json:"updated_at"`
}

type RatesResponse struct {
	BTC  CurrencyInfo `json:"BTC"`
	ETH  CurrencyInfo `json:"ETH"`
	USDT CurrencyInfo `json:"USDT"`
	Meta MetaInfo     `json:"_meta"`
}

type MetaInfo struct {
	FetchedAt time.Time `json:"fetched_at"`
	Stale     bool      `json:"stale"`
}
