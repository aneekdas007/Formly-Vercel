# Formly

**A browser-based form builder with quiz functionality, shareable forms, and response management.**

[**Live Demo →**](https://formly-app-six.vercel.app/)

Formly lets users create custom forms, publish them through shareable links, and collect responses. It also supports quiz mode with automatic scoring and a password-protected editor for managing published forms.

## Features

- **Dynamic Form Builder** — Create forms with multiple questions and customizable options.
- **Multiple Question Types** — Multiple choice, checkboxes, dropdowns, short answers, and paragraph responses.
- **Multi-section Forms** — Organize questions with section titles and descriptions.
- **Required Questions** — Mark questions that respondents must answer.
- **Quiz Mode** — Set correct answers and assign points to questions.
- **Automatic Scoring** — Evaluate quiz submissions and calculate scores automatically.
- **Shareable Forms** — Publish forms and distribute a public respondent link.
- **Protected Editing** — Secure the form editor with a password and a private edit link.
- **Response Management** — View submitted responses and quiz scores.
- **Submission Controls** — Stop accepting new responses when needed.

## Tech Stack

| Technology | Role |
|---|---|
| HTML5 | Application structure |
| CSS3 | Styling and layout |
| JavaScript (Vanilla) | Dynamic form builder and client-side interactions |
| PHP 8.4 | Backend API and application logic |
| Supabase | Database and persistent storage |
| FrankenPHP | PHP application runtime |
| Caddy | Web server |
| Vercel | Production deployment |

## Application Structure

```text
Formly-Vercel/
├── api.php
├── bootstrap.php
├── config.example.php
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

## How It Works

1. **Create:** Build a form by adding questions, choosing question types, and configuring options.
2. **Configure:** Optionally enable quiz mode, define correct answers, and assign points.
3. **Publish:** Set an editing password and publish the form.
4. **Share:** Distribute the generated respondent link.
5. **Collect:** Store submitted responses in Supabase.
6. **Manage:** Reopen the editor using the private edit link and password to update the form, review responses, or stop submissions.

## Local Development

### Prerequisites

- PHP 8.4
- PHP cURL extension
- A Supabase project

### 1. Clone the repository

```bash
git clone https://github.com/aneekdas007/Formly-Vercel.git
cd Formly-Vercel
```

### 2. Configure environment variables

Create a local `config.php` file using `config.example.php` as a reference.

Configure the following values:

| Variable | Description |
|---|---|
| `SUPABASE_URL` | Your Supabase project URL |
| `SUPABASE_SECRET_KEY` | Server-side Supabase secret key |
| `APP_URL` | Base URL of the application |

Ensure the Supabase database contains the tables and columns expected by the application.

**Never commit `config.php` or expose your Supabase secret key in client-side code.**

### 3. Start the development server

```bash
php -S localhost:8000
```

Open the application at:

```text
http://localhost:8000
```

## Database

Formly uses Supabase for persistent storage.

The application expects two tables:

- **`formly_forms`** — Stores form metadata, form definitions, password hashes, edit-token hashes, publication status, and response settings.
- **`formly_responses`** — Stores submitted answers, quiz scores, feedback, and submission timestamps.

The database schema and permissions must be configured before running the application.

## Deployment

Formly is deployed on **Vercel** using a container-based PHP runtime.

- **Runtime:** FrankenPHP
- **Web Server:** Caddy
- **Container Configuration:** `Dockerfile`
- **Server Configuration:** `Caddyfile`
- **Environment Configuration:** Vercel Project Environment Variables

The application uses environment-based configuration to keep deployment credentials outside the source code.

### Production

[https://formly-app-six.vercel.app/](https://formly-app-six.vercel.app/)

## Security Considerations

- Supabase credentials remain server-side.
- Form editing requires a private edit token and password verification.
- Passwords and edit tokens are stored as hashes.
- Public form responses do not expose stored answer keys.
- Private configuration files are excluded from the deployment context.
- Production traffic is served over HTTPS.

## Author

**Aneek Das**

[GitHub](https://github.com/aneekdas007)

---

*Built with PHP, JavaScript, and Supabase.*
