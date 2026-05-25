# PulseBoard

Real-time distributed task monitoring and orchestration platform built with Django, React, Celery, and Redis.

## Architecture

```
┌─────────┐     ┌─────────────┐     ┌─────────────┐
│  React   │────▶│    Nginx    │────▶│   Django    │
│  (Vite)  │     │  (Reverse   │     │  (DRF +     │
│          │◀────│   Proxy)    │◀────│  Channels)  │
└─────────┘     └─────────────┘     └──────┬──────┘
                       │                    │
                       │              ┌─────▼──────┐
                       │              │   Redis     │
                       │              │  (Broker +  │
                       │              │   Cache)    │
                       │              └──┬──────┬──┘
                       │           ┌─────▼──┐ ┌─▼────────┐
                       │           │ Celery  │ │  Celery  │
                       │           │ Worker  │ │  Beat    │
                       │           └─────────┘ └──────────┘
                       │
                  ┌────▼─────┐    ┌───────────┐
                  │  Flower  │    │ PostgreSQL│
                  │(Monitor) │    │           │
                  └──────────┘    └───────────┘
```

## Tech Stack

**Backend:** Django 5.1, DRF, SimpleJWT, Celery 5, Django Channels, Redis, PostgreSQL
**Frontend:** React 18, TypeScript, Vite, Tailwind CSS, Zustand, Recharts, Axios
**Infrastructure:** Docker Compose, Nginx, Flower, Daphne (ASGI)

## Features

- JWT authentication with token refresh rotation
- CRUD task definitions with configurable types (HTTP, Data Export, Email, Reports, Cleanup)
- Async task execution via Celery with retry logic and timeout handling
- Real-time status updates via WebSocket (Django Channels)
- Live analytics dashboard with hourly throughput charts
- Run history with filtering and cancel support
- Flower integration for worker monitoring
- Health check endpoint (DB, Redis, Celery status)
- Rate limiting and pagination
- Production Docker stack with Nginx reverse proxy

## Quick Start

```bash
# Clone and configure
cp .env.example .env

# Start all services
docker compose up --build

# Access
# App:     http://localhost
# API:     http://localhost/api/
# Flower:  http://localhost:5555
# Admin:   http://localhost/admin/
```

## Development

```bash
# Backend
cd backend
python -m venv .venv && source .venv/bin/activate
pip install -r requirements.txt
python manage.py migrate
python manage.py runserver

# Celery worker (separate terminal)
celery -A pulseboard worker -l info

# Frontend
cd frontend
npm install
npm run dev
```

## Testing

```bash
cd backend
pytest -v
```

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/register/` | Register new user |
| POST | `/api/auth/login/` | Obtain JWT tokens |
| POST | `/api/auth/refresh/` | Refresh access token |
| GET | `/api/auth/me/` | Current user profile |
| GET/POST | `/api/tasks/` | List/create task definitions |
| GET/PUT/DELETE | `/api/tasks/:id/` | Task definition CRUD |
| POST | `/api/tasks/:id/trigger/` | Manually trigger task |
| GET | `/api/tasks/:id/runs/` | Task run history |
| GET | `/api/runs/` | All runs (filterable) |
| POST | `/api/runs/:id/cancel/` | Cancel pending/running run |
| GET | `/api/dashboard/` | Analytics dashboard data |
| GET | `/api/health/` | Health check |
| WS | `/ws/tasks/` | Real-time task status |
