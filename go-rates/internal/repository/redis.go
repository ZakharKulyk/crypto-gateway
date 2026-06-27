package repository

import (
	"context"
	"encoding/json"
	"fmt"
	"ratesService/internal/model"
	"time"

	"github.com/redis/go-redis/v9"
)

type RedisRatesRepository struct {
	client *redis.Client
	key    string
	ttl    time.Duration
}

const defaultRatesKey = "go-rates:latest"

const defaultTTL = 90 * time.Second

func NewRedisRatesRepository(client *redis.Client) *RedisRatesRepository {
	return &RedisRatesRepository{
		client: client,
		key:    defaultRatesKey,
		ttl:    defaultTTL,
	}
}

func (r *RedisRatesRepository) Save(ctx context.Context, rates model.RatesResponse) error {
	payload, err := json.Marshal(rates)
	if err != nil {
		return fmt.Errorf("failed to marshal rates for redis: %w", err)
	}

	if err := r.client.Set(ctx, r.key, payload, r.ttl).Err(); err != nil {
		return fmt.Errorf("failed to save rates to redis: %w", err)
	}

	return nil
}

func (r *RedisRatesRepository) Get(ctx context.Context) (model.RatesResponse, error) {
	payload, err := r.client.Get(ctx, r.key).Bytes()

	if err != nil {
		if err == redis.Nil {
			return model.RatesResponse{}, nil
		}
		return model.RatesResponse{}, fmt.Errorf("failed to get rates from redis: %w", err)
	}

	var rates model.RatesResponse
	if err := json.Unmarshal(payload, &rates); err != nil {
		return model.RatesResponse{}, fmt.Errorf("failed to unmarshal rates from redis: %w", err)
	}

	return rates, nil
}
