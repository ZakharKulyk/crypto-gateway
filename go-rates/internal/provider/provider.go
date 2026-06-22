package provider

import "context"

type Rates map[string]float64

type RateProvider interface {
	GetRates(ctx context.Context, symbols []string) (Rates, error)
}
