package service

import (
	"context"
	"log"
	"ratesService/internal/model"
	"ratesService/internal/provider"
	"sync"
	"time"
)

type RatesRepository interface {
	Save(ctx context.Context, rates model.RatesResponse) error
	Get(ctx context.Context) (model.RatesResponse, error)
}

type RatesService struct {
	repo    RatesRepository
	binance provider.RateProvider
	gecko   provider.RateProvider
	targets []string
}

func NewRatesService(repo RatesRepository, binance provider.RateProvider, gecko provider.RateProvider) *RatesService {
	return &RatesService{
		repo:    repo,
		binance: binance,
		gecko:   gecko,
		targets: []string{"BTC", "ETH", "USDT"},
	}
}

func (s *RatesService) StartUpdater(ctx context.Context, interval time.Duration) {
	log.Printf("Background updater started with interval %v", interval)

	s.fetchAndStore(ctx)

	ticker := time.NewTicker(interval)
	defer ticker.Stop()

	for {
		select {
		case <-ctx.Done():
			log.Println("Background updater stopped due to context cancellation")
			return
		case <-ticker.C:
			s.fetchAndStore(ctx)
		}
	}
}

func (s *RatesService) fetchAndStore(ctx context.Context) {
	var wg sync.WaitGroup

	var binanceRates provider.Rates
	var geckoRates provider.Rates
	var bErr, gErr error

	wg.Add(2)

	go func() {
		defer wg.Done()
		binanceRates, bErr = s.binance.GetRates(ctx, s.targets)
	}()

	go func() {
		defer wg.Done()
		geckoRates, gErr = s.gecko.GetRates(ctx, s.targets)
	}()

	wg.Wait()

	now := time.Now()
	finalResponse := model.RatesResponse{
		Meta: model.MetaInfo{FetchedAt: now, Stale: false},
	}

	//BTC
	if bErr == nil && binanceRates["BTC"] > 0 {
		finalResponse.BTC = model.CurrencyInfo{USD: binanceRates["BTC"], Source: "binance", UpdatedAt: now}
	} else if gErr == nil && geckoRates["BTC"] > 0 {
		log.Println("Binance failed for BTC, fallback to CoinGecko")
		finalResponse.BTC = model.CurrencyInfo{USD: geckoRates["BTC"], Source: "coingecko", UpdatedAt: now}
	}

	//ETH
	if bErr == nil && binanceRates["ETH"] > 0 {
		finalResponse.ETH = model.CurrencyInfo{USD: binanceRates["ETH"], Source: "binance", UpdatedAt: now}
	} else if gErr == nil && geckoRates["ETH"] > 0 {
		log.Println("Binance failed for ETH, fallback to CoinGecko")
		finalResponse.ETH = model.CurrencyInfo{USD: geckoRates["ETH"], Source: "coingecko", UpdatedAt: now}
	}

	// USDT
	if gErr == nil && geckoRates["USDT"] > 0 {
		finalResponse.USDT = model.CurrencyInfo{USD: geckoRates["USDT"], Source: "coingecko", UpdatedAt: now}
	} else if bErr == nil && binanceRates["USDT"] > 0 {
		finalResponse.USDT = model.CurrencyInfo{USD: binanceRates["USDT"], Source: "binance", UpdatedAt: now}
	}

	if err := s.repo.Save(ctx, finalResponse); err != nil {
		log.Printf("Failed to save rates to repo: %v", err)
	} else {
		log.Printf("Rates successfully updated. BTC: %.2f (src: %s), ETH: %.2f, USDT: %.4f",
			finalResponse.BTC.USD, finalResponse.BTC.Source, finalResponse.ETH.USD, finalResponse.USDT.USD)
	}
}

func (s *RatesService) GetRates(ctx context.Context) (model.RatesResponse, error) {
	return s.repo.Get(ctx)
}
