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

const MaxAge = 60 * time.Second

func (r RatesResponse) HasAllRates() bool {
	return r.BTC.USD > 0 && r.ETH.USD > 0 && r.USDT.USD > 0
}

func (r RatesResponse) IsFresh(now time.Time) bool {
	if r.Meta.FetchedAt.IsZero() {
		return false
	}
	return now.Sub(r.Meta.FetchedAt) <= MaxAge
}
