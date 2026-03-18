# FlowForge — Workflow Automation Engine

A production-grade workflow automation platform (mini Zapier) built with **Laravel 11** and **Vue 3**. Design visual workflows with a drag-and-drop builder, trigger them via webhooks or cron schedules, and monitor executions in real time.

## Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                        Vue 3 SPA (TypeScript)                    │
│  ┌──────────┐  ┌──────────────────┐  ┌─────────────────────┐    │
│  │ Dashboard │  │ Workflow Builder  │  │   Run History        │   │
│  │ (Stats)   │  │ (Vue Flow Canvas) │  │ (Timeline + Logs)    │   │
│  └──────────┘  └──────────────────┘  └─────────────────────┘    │
└────────────────────────────┬────────────────────────────────────┘
                             │ REST API (Sanctum Auth)
┌────────────────────────────▼────────────────────────────────────┐
│                      Laravel 11 Backend                          │
│  ┌──────────────┐  ┌─────────────────┐  ┌──────────────────┐   │
│  │ Workflow API  │  │ Webhook Ingestion│  │ Scheduler (Cron)  │  │
│  │ CRUD + Graph  │  │ HMAC + Throttle  │  │ CronExpression    │  │
│  └──────┬───────┘  └────────┬────────┘  └────────┬─────────┘   │
│         │                   │                     │              │
│  ┌──────▼───────────────────▼─────────────────────▼─────────┐   │
│  │              WorkflowExecutor (DAG Traversal)              │  │
│  │  ┌─────────┐  ┌─────────┐  ┌──────────┐  ┌───────────┐  │  │
│  │  │Triggers │  │ Actions  │  │Conditions │  │Transformers│  │  │
│  │  │Webhook  │  │HTTP Req  │  │ If/Else   │  │Data Map    │  │  │
│  │  │Schedule │  │Email     │  │ Switch    │  │            │  │  │
│  │  │Manual   │  │Delay     │  │           │  │            │  │  │
│  │  └─────────┘  └─────────┘  └──────────┘  └───────────┘  │  │
│  └──────────────────────────────────────────────────────────┘   │
└────────────────────┬────────────────────┬───────────────────────┘
                     │                    │
              ┌──────▼──────┐      ┌──────▼──────┐
              │  PostgreSQL  │      │    Redis     │
              │  (Data)      │      │ (Queues +    │
              │              │      │  Cache)      │
              └─────────────┘      └─────────────┘
```

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Frontend | Vue 3 (Composition API), TypeScript, Tailwind CSS v4, Vue Flow, Pinia |
| Backend | Laravel 11, PHP 8.2+ |
| Database | PostgreSQL 16 |
| Cache/Queue | Redis 7, Laravel Horizon |
| Auth | Laravel Sanctum (Token-based SPA auth) |
| Testing | Pest PHP (51 tests) |

## Key Features

- **Visual Workflow Builder** — Drag-and-drop canvas with Vue Flow. Custom node components for triggers (purple), actions (blue), and conditions (green). Auto-layout, minimap, undo/redo.
- **Plugin Node Architecture** — Extensible `NodeDefinition` abstract class. Add custom nodes by extending the base class and registering in the service provider.
- **DAG Execution Engine** — `WorkflowExecutor` traverses the directed acyclic graph, dispatching each node as a queued job with retry/backoff. Condition nodes route to branches.
- **Webhook Ingestion** — Dynamic `/api/webhooks/{id}/{token}` endpoint with HMAC-SHA256 signature verification and per-workflow rate limiting.
- **Cron Scheduler** — `workflows:schedule` command evaluates cron expressions every minute for scheduled triggers.
- **State Machine** — Workflows transition through `draft → active → paused → archived` with validated transitions.
- **Real-time Monitoring** — Dashboard with stats, run history table, and per-run node execution timeline.
- **Horizon Queue Monitoring** — Dedicated queue supervisors with auto-scaling, separate workflow queue isolation.

## Getting Started

### Prerequisites

- PHP 8.2+, Composer
- Node.js 18+, npm
- Docker & Docker Compose (for Postgres + Redis)

### Setup

```bash
# Clone and install
git clone <repo-url> flowforge && cd flowforge
composer install
npm install

# Start infrastructure
docker compose up -d

# Configure environment
cp .env.example .env
php artisan key:generate

# Run migrations
php artisan migrate

# Build frontend
npm run build

# Start development servers
php artisan serve &
npm run dev &
php artisan horizon &
```

### Running Tests

```bash
php artisan test           # Run all tests
php artisan test --filter=AuthTest  # Run specific test
```

## API Reference

### Authentication
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/register` | Register new user |
| POST | `/api/auth/login` | Login, returns token |
| POST | `/api/auth/logout` | Revoke current token |
| GET | `/api/auth/me` | Get authenticated user |

### Workflows
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/workflows` | List user's workflows |
| POST | `/api/workflows` | Create workflow |
| GET | `/api/workflows/{id}` | Get workflow with nodes/edges |
| PUT | `/api/workflows/{id}` | Update workflow (name, state) |
| DELETE | `/api/workflows/{id}` | Delete workflow |
| POST | `/api/workflows/{id}/duplicate` | Duplicate workflow |
| GET | `/api/workflows/{id}/export` | Export as JSON |
| POST | `/api/workflows/import` | Import from JSON |
| POST | `/api/workflows/{id}/trigger` | Manually trigger |
| GET | `/api/node-catalog` | List available node types |

### Workflow Nodes & Edges
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/workflows/{id}/nodes` | Add node |
| PUT | `/api/workflows/{id}/nodes/{nodeId}` | Update node config/position |
| DELETE | `/api/workflows/{id}/nodes/{nodeId}` | Remove node + edges |
| POST | `/api/workflows/{id}/edges` | Connect nodes |
| DELETE | `/api/workflows/{id}/edges/{edgeId}` | Disconnect nodes |

### Runs & Monitoring
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/stats` | Dashboard statistics |
| GET | `/api/workflows/{id}/runs` | Run history |
| GET | `/api/workflows/{id}/runs/{runId}` | Run detail with logs |
| POST | `/api/workflows/{id}/runs/{runId}/retry` | Retry failed run |
| POST | `/api/workflows/{id}/runs/{runId}/cancel` | Cancel running run |

### Webhooks (Public)
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/webhooks/{workflowId}/{token}` | Trigger workflow via webhook |

## Built-in Node Types

### Triggers
- **Webhook** — HTTP request triggers the workflow
- **Schedule** — Cron-based recurring execution
- **Manual** — Triggered from the dashboard

### Actions
- **HTTP Request** — Call external APIs with template interpolation
- **Send Email** — Send email notifications
- **Delay** — Pause execution for N seconds
- **Transform Data** — Map and reshape data between nodes

### Conditions
- **If/Else** — Branch on field comparison (8 operators: eq, neq, gt, gte, lt, lte, contains, exists)
- **Switch** — Multi-branch routing based on field value

## Adding Custom Nodes

```php
// app/Workflow/Nodes/Actions/SlackNotifyAction.php
class SlackNotifyAction extends NodeDefinition
{
    public function name(): string { return 'Slack Notify'; }
    public function type(): string { return 'action'; }
    public function description(): string { return 'Send a Slack message'; }
    public function icon(): string { return 'message-square'; }
    public function color(): string { return '#3b82f6'; }

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'webhook_url' => ['type' => 'string'],
                'message' => ['type' => 'string'],
            ],
            'required' => ['webhook_url', 'message'],
        ];
    }

    public function execute(array $config, array $input): array
    {
        Http::post($config['webhook_url'], ['text' => $config['message']]);
        return ['sent' => true];
    }
}

// Register in WorkflowServiceProvider::register()
$registry->register(SlackNotifyAction::class);
```

## Project Structure

```
app/
├── Console/Commands/ScheduleWorkflows.php   # Cron scheduler
├── Enums/                                    # WorkflowState, NodeType, ExecutionStatus
├── Http/
│   ├── Controllers/Api/                      # REST controllers
│   ├── Requests/                             # Form validation
│   └── Resources/                            # API transformers
├── Jobs/ExecuteNodeJob.php                   # Queued node execution
├── Models/                                   # Eloquent models
├── Policies/WorkflowPolicy.php              # Authorization
├── Services/
│   ├── WorkflowExecutor.php                  # DAG traversal engine
│   └── NodeRegistry.php                      # Plugin registry
└── Workflow/Nodes/                           # Node definitions
    ├── NodeDefinition.php                    # Abstract base
    ├── Triggers/                              # Webhook, Schedule, Manual
    ├── Actions/                               # HTTP, Email, Delay, Transform
    └── Conditions/                            # If/Else, Switch

resources/js/
├── api/                                       # API client + workflow endpoints
├── components/
│   ├── ui/                                    # 9 design system components
│   └── workflow/                              # Builder node components
├── composables/                               # Reusable logic
├── layouts/                                   # App + Auth layouts
├── pages/                                     # Dashboard, Auth, Workflows
├── router/                                    # Vue Router config
└── stores/                                    # Pinia state management
```

## Deployment

```bash
# Production build
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Queue workers (via Horizon)
php artisan horizon

# Scheduler (add to crontab)
* * * * * cd /path/to/flowforge && php artisan schedule:run >> /dev/null 2>&1
```

## License

MIT
