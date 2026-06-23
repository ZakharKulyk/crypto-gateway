package repository

import (
	"context"
	"ratesService/internal/model"
	"sync"
)

type MemoryRatesRepository struct {
	rates model.RatesResponse
	mu    sync.RWMutex
}

func NewMemoryRatesRepository() *MemoryRatesRepository {
	return &MemoryRatesRepository{}
}

func (r *MemoryRatesRepository) Save(ctx context.Context, rates model.RatesResponse) error {
	r.mu.Lock()
	defer r.mu.Unlock()
	r.rates = rates
	return nil
}

func (r *MemoryRatesRepository) Get(ctx context.Context) (model.RatesResponse, error) {
	r.mu.RLock()
	defer r.mu.RUnlock()
	return r.rates, nil
}
