# ADR 0001: Backend Stack

## Status

Accepted

## Context

Choosing the backend technology stack for MedCore enterprise medical platform.

## Decision

- **Framework**: Laravel 12
- **Runtime**: PHP 8.4
- **Database**: MariaDB (with MySQL compatibility)
- **Cache/Queue**: Redis
- **Storage**: MinIO (S3-compatible)
- **WebSockets**: Laravel Reverb
- **API**: RESTful with versioned routes (/api/v1/)

## Rationale

- Laravel provides rapid development, mature ecosystem, and strong community
- PHP 8.4 offers latest performance improvements and type safety
- MariaDB for reliability and performance
- Redis for session, cache, and queue management
- MinIO for S3-compatible local storage without cloud dependency
- Reverb for first-party WebSocket support

## Consequences

- Team needs PHP/Laravel expertise
- Follows Laravel conventions and patterns
- Docker-based development environment

## Phase 2-B Status (2026-07-30)

- Docker compose stack built and running (11 services)
- Health API v1 operational (`GET /api/v1/health`, `GET /api/v1/health/dependencies`)
- All dependency checks pass: MariaDB, Redis, MinIO
- Laravel tests: 10/10 passing (Feature + Unit)
- Pint code style: PASS (34 files)
- Composer audit: No vulnerabilities
- Nginx gateway routing: all routes working
- Development secrets rotated and gitignored
