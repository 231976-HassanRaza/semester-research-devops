# Data dictionary
Source: ERA5 reanalysis via Open-Meteo archive API (free, no key). Window 2020-01-01 → 2025-12-31, timezone Asia/Karachi. Cities and coordinates: `cities.py`.

| File | Rows | Description |
|---|---|---|
| `raw_daily.csv` | 21,920 | `city`, `date` + 36 raw daily variables |
| `model_ready.csv` | 21,620 | raw + engineered features + next-day targets (73 columns) |
| `sample_inputs.csv` | 20 | one rain-followed and one dry-followed example per city (used by the UI) |
| `rain_correlation_between_cities.csv` | 10×10 | correlation of daily rainfall between cities (data audit) |

**Raw variables:** temperature (max/min/mean, apparent), precipitation_sum, rain_sum, precipitation_hours, shortwave radiation, wind speed/gust/direction, ET0, sunshine & daylight duration; daily aggregates of hourly humidity (`rh_*`), dew point, sea-level/surface pressure, cloud cover (total/low/mid/high), wind speed, wind-direction sin/cos, vapour-pressure deficit, soil moisture, `pressure_range`.
**Engineered:** `doy_sin/cos`, `month`, `is_monsoon` (Jul-Sep), `temp_range`, `dewpoint_depression`, lags 1-3 of six variables, rolling rainfall sums (3/7/14/30 d), humidity means (3/7 d), pressure change (1/3 d), `days_since_rain`.
**Targets (never inputs):** `precip_next_day`, `rain_next_day` (≥ 1 mm, the label used), `heavy_next_day` (≥ 10 mm), `rain_class_next_day`.
**Preprocessing:** `build_dataset.py` (download/cache → parse → engineer → drop rows without 30-day history or next-day target). Reproduce: `python dataset/build_dataset.py`.
