# AI Document Summarizer Backend (Laravel 12 + PostgreSQL)

A robust backend REST API built using Laravel 12 and PostgreSQL to ingest documents, summarize them asynchronously using Google Gemini API (with a seamless local mock fallback), and stream the live status/chunks back to users via Server-Sent Events (SSE).

---

## Technical Features
- **Sanctum Authentication**: Secure registration, login, and token-based protection.
- **Role-Based Access Control**: Admins can view/edit all records; users are restricted to their own.
- **Asynchronous Execution**: Summarization tasks run in a background queue driver (`queue:work`) to keep HTTP responses under 20ms.
- **SSE Typewriter Live Streaming**: Connects via `text/event-stream` to receive incremental generated chunks from the background worker.
- **UUID Keys**: Documents use UUIDs as primary keys to secure public URLs against guessing.
- **Mock Fallback**: Works out-of-the-box using simulated Gemini summaries if no `GEMINI_API_KEY` is provided in `.env`.

---

## Setup Instructions

### 1. Database & Environment Configuration
Copy the template `.env` file:
```bash
copy .env.example .env
```
Ensure you have a PostgreSQL instance running locally. In `.env`, fill in your PostgreSQL credentials:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=ai_summarizer
DB_USERNAME=postgres
DB_PASSWORD=your_password
```
*(Optional)* Add a Gemini API Key to enable real AI generation:
```env
GEMINI_API_KEY=AIzaSy...
```

### 2. Install Project Dependencies
Run composer to install all Laravel dependencies:
```bash
composer install
```
Generate the app key:
```bash
php artisan key:generate
```

### 3. Run Migrations & Seed Default Users
Build the database tables and populate the default admin and user credentials:
```bash
php artisan migrate:fresh --seed
```
This registers the following standard test credentials:
- **Administrator**: `admin@example.com` / `password` (has access to all documents)
- **Normal User 1**: `user1@example.com` / `password`
- **Normal User 2**: `user2@example.com` / `password`

### 4. Start the Application Servers
To test the flow, you must run both the API server and the background queue worker side-by-side:

* **API Server** (starts the site on `http://127.0.0.1:8000`):
  ```bash
  php artisan serve
  ```
* **Background Queue Worker** (listens for and executes summarization jobs):
  ```bash
  php artisan queue:work
  ```

---

## API Endpoints List

### Authentication
- `POST /api/auth/register` — Create a user. Accepts `name`, `email`, `password`, `password_confirmation`. Returns auth token. (201)
- `POST /api/auth/login` — Login. Accepts `email`, `password`. Returns auth token. (200)
- `POST /api/auth/logout` — Revokes current token. Requires Bearer Token. (200)

### Document Management (Protected by Bearer Token)
- `GET /api/documents` — Paginated list of documents. Filter by status using `?status=pending|processing|completed|failed`. Users see their own; Admins see all. (200)
- `POST /api/documents` — Create document. Accepts `title`, `body` (validated ≤ 5000 words). Status is set to `pending` and job is queued. (202)
- `GET /api/documents/{id}` — View single document details. (200)
- `PATCH /api/documents/{id}` — Update document. Editing the `body` resets the summary to null and re-triggers background processing. (200)
- `DELETE /api/documents/{id}` — Delete document. (204)

### Real-Time Streaming
- `GET /api/documents/{id}/summary/stream` — Establishes a Server-Sent Events (SSE) connection (`text/event-stream`). Streams status modifications and chunk inputs in real-time as the background job processes them.
