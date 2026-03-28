# OGMap

![OGMap Logo](assets/branding/ogmap-logo-3d-transparent-wordmark-v2.png)

OGMap is a visual map and scouting companion for OGame universes. It combines a Tampermonkey collector, a PHP API, and two browser-based map views to turn scanned galaxy data into an interactive 2D and 3D overview of known systems, planets, moons, players, and alliances.

## What OGMap Does

OGMap helps you collect and explore galaxy intelligence from OGame:

- Scans galaxy data through a userscript running on the OGame galaxy screen (optional)
- Sends the discovered data to a PHP backend (optional)
- Stores planets, moons, players, alliances, and scan timestamps in MariaDB
- Caches planet and moon images locally for fast map rendering
- Visualizes the scanned universe in both a 2D and 3D map
- Lets you jump back into the matching OGame galaxy view from a map tooltip

## Screenshots

### Landing / Branding

![OGMap Logo](assets/branding/ogmap-logo-3d-transparent-wordmark-v2.png)

### 2D Map

![2D Map Screenshot 1](assets/screenshots/screenshot_2dMap_01.jpg)
![2D Map Screenshot 2](assets/screenshots/screenshot_2dMap_02.jpg)
![2D Map Screenshot 3](assets/screenshots/screenshot_2dMap_03.jpg)

### 3D Map

![3D Map Screenshot 1](assets/screenshots/screenshot_3dMap_01.jpg)
![3D Map Screenshot 2](assets/screenshots/screenshot_3dMap_02.jpg)
![3D Map Screenshot 3](assets/screenshots/screenshot_3dMap_03.jpg)

## Main Components

### Frontend

- `index.php`
  Landing page with project overview, install hints, and entry points to the maps
- `map.php`
  Interactive 2D galaxy map rendered in the browser
- `map3d.php`
  3D map shell and HUD
- `map3d.js`
  Three.js scene, controls, rendering, focus navigation, and tooltips

### Backend

- `api/galaxy.php`
  Ingest endpoint for scanned galaxy data from the userscript
- `api/map.php`
  Read API for available universes and map data
- `api/image-cache.php`
  Stores local copies of planet and moon images

### Collector

- `ogmap-collector.user.js`
  Tampermonkey userscript that uses galaxy responses inside OGame, as structured data, and submits it to the API

## How It Works

1. You open the OGame galaxy view with the userscript enabled.
2. The userscript reads the galaxy response and extracts planet, moon, player, alliance, and coordinate data.
3. The payload is sent to `api/galaxy.php`.
4. The backend stores or updates the data in MariaDB.
5. Planet and moon images are cached locally into `assets/cache/`.
6. The 2D and 3D maps load data from `api/map.php` and render the scanned universe.

## Features

- 2D and 3D visualization of scanned OGame universes
- Universe selector and galaxy filters
- Planet and moon rendering
- Deterministic star visuals with multiple sun variants
- Alliance-aware color accents
- Overlay for inactive targets
- Tooltip pinning and direct links back to the OGame galaxy screen
- Local image caching for planet and moon assets
- Lightweight live-reload watcher for map deployment

## Setup

### 1. Configure the Database Connection

Use `config/dbconnection_sample.php` as your template and create:

- `config/dbconnection.php`

Expected constants:

- `DB_HOST`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`
- `DB_CHARSET`

### 2. Provide the Database Schema

The application expects MariaDB tables for at least:

- `planets`
- `players`
- `alliances`
- `scan_log`

Initialize the Database with the sql File
`/config/init_db.sql`

### 3. Deploy the Project

Serve the project through a PHP-capable web server so that:

- `index.php` is reachable in the browser
- `api/galaxy.php` can receive POST requests from the userscript
- `api/map.php` can serve JSON to the map clients

### 4. (optional for map users) Install the Userscript

Install `ogmap-collector.user.js` in Tampermonkey and make sure its configured API endpoint matches your deployment.

The script is designed to run on OGame galaxy pages and uploads scan results automatically.

Before using it, update the target URLs inside `ogmap-collector.user.js` so they point to your own deployment.
This especially applies to the API endpoint and, if you self-host the script, the userscript update/download URLs.

## Image Handling

OGMap prefers locally cached image URLs written during ingest:

- planet images are cached below `assets/cache/planets/`
- moon images are cached below `assets/cache/moons/`

The `assets/planets/` folder remains as an optional legacy fallback for sprite files when no cached local image URL is available.

## Tech Stack

- PHP
- MariaDB
- JavaScript
- D3.js for the 2D map
- Three.js for the 3D map
- Tampermonkey for OGame data collection

## Status

OGMap is an actively iterated personal tool focused on practical scouting, map clarity, and visual presentation for OGame universes.
