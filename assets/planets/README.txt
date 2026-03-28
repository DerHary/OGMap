This directory is an optional legacy fallback for planet and moon PNG sprites.

The preferred source for rendered bodies is the locally cached image URL stored in the database
and served via `assets/cache/planets/` or `assets/cache/moons/`.

If no cached local image URL is available, the 2D and 3D maps may still try to load a sprite from:
`assets/planets/<planet.image>.png`

Example filenames:
- `dry_5.png`
- `normal_6.png`
- `normal_7.png`
- `jungle_9.png`

If no matching file exists here, the map falls back to its built-in dot rendering.
