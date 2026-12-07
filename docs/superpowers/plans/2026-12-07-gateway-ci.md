# Gateway CI Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox syntax for tracking.

**Goal:** Run Laravel, Go and the complete Docker Compose stack on every push and pull request.

**Architecture:** One workflow runs three jobs on Ubuntu. A Compose override scopes resources to the CI project, and the smoke script coordinates the real services and their observable outcomes.

**Tech Stack:** GitHub Actions, Docker Compose, Bash, Laravel and PHPUnit, Go, MySQL 8, Redis.

**Spec:** [Gateway CI design](../specs/2026-12-07-gateway-ci-design.md)

## Global Constraints

- Use the checked-in application images and the existing Makefile targets for the SQLite and Go suites.
- Provision transient resources, avoid host ports for the smoke stack, and preserve local Compose services and data.
- Seed synthetic rates in Redis. A skipped or empty concurrency test fails CI.

## Review Focus

- Pushes and updates to open PRs each trigger the workflow, even if they refer to the same commit.
- Existing local Compose resources and environment files are isolated from the smoke script.
- Passing startup alone cannot satisfy the worker or scheduler probes.
- External exchange availability cannot alter expected fixture rates.
- The script preserves failure status and captures container logs before teardown.

## Task 1: Configure workflow and functional smoke checks

- [x] Validate that the requested workflow and smoke entry point are absent before setup.
- [x] Add `.github/workflows/ci.yml` with push, pull request and manual triggers and separate SQLite, Go and Compose jobs.
- [x] Add `compose.ci.yml` to remove fixed container names and published ports and to prevent the Go updater from replacing fixture rates with live rates.
- [x] Add `scripts/ci/smoke-compose.sh` and `laravel-app/tests/Smoke/compose.php` to exercise migrations, the MySQL concurrency test, HTTP startup, fixture rates, actual queue consumption and expiry by the scheduler.
- [x] Validate Compose config, Bash and PHP syntax, and the workflow with actionlint. Run the existing suites and smoke script in a fresh checkout. Verify a failing probe exits nonzero and a failed stack run prints logs before teardown.
- [x] Document the commands, triggers and log locations in the existing Docker README.
