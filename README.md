# The Daily Monitors

> Editorial publishing platform with a lightweight PHP core.

`PHP 8.3` · `MySQL` · `JavaScript` · `Composer`

---

## Overview

A news and editorial platform: article authoring, categories and tags, scheduled publishing, an
editorial admin panel, and a public reading experience. Built on a small in-house PHP core so the whole
request path is visible.

## Features

- Article authoring with drafts and scheduling
- Category, tag and featured-content management
- Admin panel with role-based access
- Geo-aware content and analytics hooks
- CLI for operational tasks

## Tech Stack

- PHP 8.3
- MySQL
- JavaScript
- Composer

## Project Structure

```
TheDailyMonitors/
├── `app/` — controllers and views
├── `core/` — framework core
├── `cli/` — command-line tools
├── `migrations/` — schema
```

## Getting Started

```bash
git clone https://github.com/codebyhweb/TheDailyMonitors
```

```
cp .env.example .env
```

```
composer install
```

```
php migrations.php
```

## Configuration

Secrets are never committed. Copy `.env.example` to `.env` and supply your own values.



## License

MIT — see [LICENSE](LICENSE).

---

Built by [CodeByHWeb](https://github.com/codebyhweb).
