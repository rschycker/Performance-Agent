# Northpeak Outfitters

A small storefront for outdoor gear, written in plain PHP with MariaDB. It has no Composer dependencies.

| Path | Page |
| --- | --- |
| `/` | Home, featured products |
| `/category/{slug}` | Category listing |
| `/product/{id}` | Product detail, reviews and similar products |
| `/reports/sales` | Sales by category and month |
| `/health` | Health check |

`bin/setup.php` creates the schema and loads the sample catalogue on first deploy.
`bin/traffic.php` runs as a worker and browses the site like a visitor would.

| Variable | Default | Purpose |
| --- | --- | --- |
| `TRAFFIC_ENABLED` | `1` | Set to `0` to idle the traffic worker |
| `TRAFFIC_DELAY_MS` | `400` | Average pause between page views |
