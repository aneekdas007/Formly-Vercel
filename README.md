
# Formly

A browser-based form builder for creating, sharing, and managing forms.

## Overview

Formly allows users to build custom forms, share them through public links, and collect responses. It includes a dynamic form editor, multiple question types, multi-section forms, and quiz functionality with automatic scoring.

Form owners can manage their forms through a password-protected editing interface.

## Features

- Dynamic form builder
- Multiple question types
- Multi-section forms
- Required questions
- Quiz mode with automatic scoring
- Public form sharing
- Password-protected editing
- Response management
- Controls for accepting or stopping submissions

## Tech Stack

| Technology | Purpose |
|---|---|
| HTML, CSS | Structure and styling |
| JavaScript | Client-side interactions |
| PHP 8.4 | Backend API |
| Supabase | Database and persistent storage |
| FrankenPHP | PHP application runtime |
| Caddy | Web server |
| Vercel | Deployment platform |

## Project Structure

```text
Formly-Vercel/
├── api.php
├── bootstrap.php
├── Dockerfile
├── Caddyfile
├── index.php
├── create/
│   ├── index.php
│   ├── main.js
│   └── style.css
├── view/
│   ├── index.php
│   └── main.js
└── README.md
```

## Local Setup

### Requirements

- PHP 8.4
- PHP cURL extension
- A Supabase project

### Run the application

Clone the repository:

```bash
git clone https://github.com/aneekdas007/Formly-Vercel.git
cd Formly-Vercel
```

Configure the environment variables listed below, then start the PHP development server:

```bash
php -S localhost:8000
```

Open `http://localhost:8000`.

## Supabase Configuration

Formly uses two Supabase tables:

### `formly_forms`

Stores form metadata, form data, password hashes, editing-token hashes, publishing status, and response settings.

### `formly_responses`

Stores submitted answers, quiz scores, feedback, and submission timestamps.

Configure the database schema and permissions before deploying.

## Environment Variables

Set the following variables in the deployment platform:

| Variable | Description |
|---|---|
| `SUPABASE_URL` | Supabase project URL |
| `SUPABASE_SECRET_KEY` | Server-side Supabase secret key |
| `APP_URL` | Public application URL |

Do not commit credentials or place the Supabase secret key in frontend code.

For local development, these variables can be supplied through your environment or a local `config.php` file. Never commit `config.php`.

## Deployment

The application is configured for container-based deployment using FrankenPHP and Caddy.

The root-level `Dockerfile` defines the PHP runtime, while `Caddyfile` configures request handling and PHP execution.

For Vercel deployment:

1. Import this repository as a separate Vercel project.
2. Use the container deployment configuration.
3. Add the required environment variables in Vercel Project Settings.
4. Deploy and verify form creation, editing, public viewing, and response submission.

## Security

- Supabase credentials are accessed server-side.
- Editing access uses token-based authentication.
- Passwords and editing tokens are stored as hashes.
- Private configuration files must not be committed.
- Use HTTPS for production deployments.

## Author

**Aneek Das**

GitHub: [@aneekdas007](https://github.com/aneekdas007)
