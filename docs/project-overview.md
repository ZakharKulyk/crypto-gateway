# Cryptocurrency Payment Gateway

## Purpose
Multi-network cryptocurrency payment processing system.

## Technology Stack
- Backend: Laravel
- Exchange rate service: Go
- Database: MySQL
- Rates storage: Redis
- Laravel queues: database driver by default, configurable via `QUEUE_CONNECTION`
- Containerization: Docker

## Blockchain Networks
- Bitcoin Testnet4
- Ethereum Sepolia
- Tron Nile (TRC-20)

## Core Responsibilities
- Invoice management
- Blockchain transaction monitoring
- Deposit detection
- Payment confirmation tracking
- Invoice payment status management

## Project Status
Existing implementation undergoing architecture
review and refactoring.
