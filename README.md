# Ecoflow Middleware

Laravel middleware for integrating with EcoFlow devices (especially PowerOcean). It supports two complementary API paths:

1. **Developer API** — Official IoT platform with HMAC-SHA256 signed HTTP requests (`accessKey` + `secretKey`).
2. **Private App API + MQTT** — Same path as the EcoFlow mobile app and [ecoflow-powerocean-ha](https://github.com/Feberdin/ecoflow-powerocean-ha): app login, temporary MQTT credentials, and real-time Protobuf telemetry.

## Requirements

- PHP 8.3+
- Composer
- Laravel 13
- EcoFlow developer account (for Developer API commands)
- EcoFlow app account (for MQTT telemetry commands)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

Copy credentials into `.env` (see [Environment variables](#environment-variables) below).

## Environment variables

### Developer API (HMAC signing)

Used by `ecoflow:test-auth`, `ecoflow:test-quota`, and `ecoflow:test-phase-a`.

| Variable | Required | Default | Description |
|----------|----------|---------|-------------|
| `ECOFLOW_API_HOST` | No | `https://api.ecoflow.com` | Developer API base URL. EU users may need `https://api-e.ecoflow.com`. |
| `ECOFLOW_ACCESS_KEY` | Yes* | — | Access key from the [EcoFlow developer portal](https://developer.ecoflow.com). |
| `ECOFLOW_SECRET_KEY` | Yes* | — | Secret key from the developer portal. |
| `ECOFLOW_HTTP_TIMEOUT` | No | `10` | HTTP request timeout in seconds. |
| `ECOFLOW_HTTP_CONNECT_TIMEOUT` | No | `3` | HTTP connect timeout in seconds. |

\* Required for commands that read from `.env`. `ecoflow:test-auth` can also accept keys via CLI options.

### Private App API + MQTT

Used by `ecoflow:test-mqtt-telemetry`. These are your **EcoFlow app** login credentials, not developer API keys.

| Variable | Required | Default | Description |
|----------|----------|---------|-------------|
| `ECOFLOW_EMAIL` | Yes | — | EcoFlow app account email. |
| `ECOFLOW_PASSWORD` | Yes | — | EcoFlow app account password. |
| `ECOFLOW_APP_API_HOST` | No | `https://api.ecoflow.com` | Private API base URL for login and MQTT cert fetch. |
| `ECOFLOW_APP_MQTT_HOST` | No | `mqtt-e.ecoflow.com` | MQTT broker hostname (overridden by API response when provided). |
| `ECOFLOW_APP_MQTT_PORT` | No | `8883` | MQTT broker port. |
| `ECOFLOW_APP_HTTP_TIMEOUT` | No | `15` | HTTP timeout for app login / certification requests. |
| `ECOFLOW_APP_MQTT_TIMEOUT` | No | `20` | Seconds to wait for MQTT telemetry after connecting. |

**Notes for MQTT path:**

- App **2FA must be disabled** in the EcoFlow app.
- Device serial numbers are normalized to uppercase automatically.
- PowerOcean Plus may return error `1006` on the Developer API; the MQTT path is the recommended approach for real-time PowerOcean data.

## Artisan commands

### `ecoflow:test-auth`

Verify Developer API credentials and list bound devices.

```bash
php artisan ecoflow:test-auth \
  --access-key=YOUR_ACCESS_KEY \
  --secret-key=YOUR_SECRET_KEY
```

Optional host override:

```bash
php artisan ecoflow:test-auth \
  --access-key=YOUR_ACCESS_KEY \
  --secret-key=YOUR_SECRET_KEY \
  --host=https://api-e.ecoflow.com
```

### `ecoflow:test-quota`

Fetch all quota values for a device using Developer API credentials from `.env`.

```bash
php artisan ecoflow:test-quota R37EXAMPLE000001
```

### `ecoflow:test-phase-a`

Fetch Phase A real-time data (voltage, current, power) via the Developer API `POST /iot-open/sign/device/quota` endpoint.

```bash
php artisan ecoflow:test-phase-a HJ31ZDH2ZF690029
```

Requires `ECOFLOW_ACCESS_KEY` and `ECOFLOW_SECRET_KEY` in `.env`.

### `ecoflow:test-mqtt-telemetry`

Fetch real-time telemetry via the private app API and MQTT (Phase A/B/C, energy stream, etc.). Recommended for PowerOcean.

```bash
php artisan ecoflow:test-mqtt-telemetry R37EXAMPLE000001
```

Requires `ECOFLOW_EMAIL` and `ECOFLOW_PASSWORD` in `.env`.

## Programmatic usage

### Developer API

```php
use App\Services\Ecoflow\EcoflowAuthService;

$service = app(EcoflowAuthService::class);

// Verify credentials and list devices
$auth = $service->authenticate();

// All quota for a serial number
$quota = $service->getAllQuota('R37EXAMPLE000001');

// Phase A data only
$phaseA = $service->getPhaseAData('HJ31ZDH2ZF690029');
```

### Private App API + MQTT

```php
use App\Services\Ecoflow\EcoflowPowerOceanService;

$service = app(EcoflowPowerOceanService::class);

$result = $service->fetchTelemetry('R37EXAMPLE000001');

$result->phaseA->vol;         // Phase A voltage
$result->phaseB->actPwr;      // Phase B active power
$result->energyStream?->soc;   // Battery SOC (%)
$result->batteries;            // Per-pack battery data
```

## Architecture overview

```
Developer API                          Private App API + MQTT
─────────────────                      ─────────────────────────
EcoflowSignatureGenerator              EcoflowAppAuthService
        │                                      │
EcoflowAuthService                     EcoflowMqttClient
  • authenticate()                           │
  • getAllQuota()                    EcoflowProtobufDecoder
  • getPhaseAData()                          │
                                     EcoflowPowerOceanService
                                       • fetchTelemetry()
```

| Concern | Developer API | MQTT path |
|---------|---------------|-----------|
| Credentials | `ECOFLOW_ACCESS_KEY` / `SECRET_KEY` | `ECOFLOW_EMAIL` / `PASSWORD` |
| Auth | HMAC-SHA256 per request | Bearer token + MQTT cert |
| Phase data | `POST …/device/quota` with `pcsAPhase` | Protobuf `JTS1_EMS_HEARTBEAT` |
| Real-time | Request/response | Push stream over MQTT |

## Testing

```bash
# All tests
php artisan test --compact

# Ecoflow-related tests only
php artisan test --compact --filter=Ecoflow
```

Tests use `Http::fake()` and a fake MQTT client — no live API or broker connections in CI.

## Project structure

```
app/
├── Console/Commands/Ecoflow/     # Artisan test commands
├── Data/Ecoflow/                 # Result DTOs
├── Services/Ecoflow/
│   ├── EcoflowAuthService.php    # Developer API
│   ├── EcoflowPowerOceanService.php
│   ├── EcoflowSignatureGenerator.php
│   ├── App/EcoflowAppAuthService.php
│   └── Mqtt/
│       ├── EcoflowMqttClient.php
│       └── EcoflowProtobufDecoder.php
config/services.php               # ecoflow + ecoflow_app config blocks
```

## License

MIT
