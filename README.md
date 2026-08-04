# AI Document Summarizer

Laravel 12 + PostgreSQL backend for asynchronous AI-powered document summarization with real-time Server-Sent Events (SSE) streaming.

## Features

* **RESTful API**: Built with Laravel 12.
* **Database Persistence**: PostgreSQL database with migration-driven schema.
* **Authentication**: Token-based security using Laravel Sanctum.
* **Role-Based Authorization**: Distinct access permissions for Admin vs. User roles.
* **UUID Resource Keys**: Document records utilize secure, unguessable UUIDs.
* **Asynchronous Processing**: Background summarization tasks powered by Laravel Queues.
* **Event-Driven Workflow**: Incremental status updates run through dispatchable Events and Listeners.
* **Real-Time Streaming**: Live typewriter-style summary updates broadcasted via Server-Sent Events (SSE).
* **AI Engine**: Seamless Google Gemini API integration with an automatic deterministic mock fallback if offline.

---

## Setup

### 1. Clone the repository
```bash
git clone https://github.com/Anugraha2526/ai-document-summarizer.git
cd ai-document-summarizer
```

### 2. Install dependencies
```bash
composer install
```

### 3. Configure environment
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Configure PostgreSQL & Queue
Edit `.env` and set your local credentials:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=ai_summarizer
DB_USERNAME=postgres
DB_PASSWORD=postgres

QUEUE_CONNECTION=database
```

### 5. Run migrations and seeders
```bash
php artisan migrate --seed
```

### Seeded Test Accounts
The seeder registers the following test profiles in the system:

| Role  | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@example.com` | `password` |
| **User** | `user1@example.com` | `password` |
| **User** | `user2@example.com` | `password` |

### 6. Start the application
* **Terminal 1 (Serve API):**
  ```bash
  php artisan serve
  ```
* **Terminal 2 (Queue Worker):**
  ```bash
  php artisan queue:work
  ```

### Optional: Enable real Gemini summaries
Set your Google AI Studio API Key in `.env` to switch from the local mock summary to the real AI endpoint:
```env
GEMINI_API_KEY=your_google_ai_studio_key
GEMINI_MODEL=gemini-2.5-flash
```

> [!NOTE]
> **Mock Fallback Mode**
> If no API key is configured or the external API is unavailable, the application automatically falls back to a deterministic mock summarization mode so the queue and SSE pipeline can still be demonstrated locally.

---

## API Endpoints

### Authentication
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| POST | `/api/auth/register` | Register a new user |
| POST | `/api/auth/login` | Login and receive a Sanctum token |

### Documents
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| GET | `/api/documents` | Paginated list of documents |
| POST | `/api/documents` | Create and queue a document for summarization |
| GET | `/api/documents/{id}` | Retrieve a single document |
| PATCH | `/api/documents/{id}` | Update a document (re-queues if body changes) |
| DELETE | `/api/documents/{id}` | Delete a document |
| GET | `/api/documents/{id}/summary/stream` | Stream summary generation progress via SSE |

---

## API Testing

The API is documented using `curl` because the project includes a Server-Sent Events (SSE) streaming endpoint. `curl -N` is the most reliable way to observe incremental summary generation from the SSE endpoint in real time across Windows, Linux, and macOS terminals.

> [!NOTE]
> The login endpoint returns a JSON response containing a `token` field. Copy that token and use it in the `Authorization: Bearer YOUR_TOKEN` header for all authenticated document endpoints.

Choose the commands below matching your operating system or shell:

### Option A: Linux, macOS, and Git Bash (Standard Bash)

#### 1. Login Request
```bash
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email": "user1@example.com", "password": "password"}'
```

#### 2. Create Document Request
```bash
curl -X POST http://127.0.0.1:8000/api/documents \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"title": "Test Document", "body": "Laravel 12 provides routing, queues, events, and real-time features."}'
```

#### 3. Streaming Request
```bash
curl -N -H "Authorization: Bearer YOUR_TOKEN" http://127.0.0.1:8000/api/documents/{id}/summary/stream
```

---

### Option B: Windows PowerShell (curl.exe)

PowerShell requires the `--%` (stop-parsing) flag and escaped double quotes to pass JSON arguments to external binaries properly.

> [!IMPORTANT]
> Because `--%` halts PowerShell parsing, variable expansion (e.g. `$token` or `$docId`) is disabled. You must manually copy/paste your actual token string (after `Bearer `) and document UUID directly into the commands.

#### 1. Login Request
```powershell
curl.exe --% -X POST http://127.0.0.1:8000/api/auth/login -H "Content-Type: application/json" -H "Accept: application/json" -d "{\"email\":\"user1@example.com\",\"password\":\"password\"}"
```

#### 2. Create Document Request
```powershell
curl.exe --% -X POST http://127.0.0.1:8000/api/documents -H "Authorization: Bearer YOUR_TOKEN" -H "Content-Type: application/json" -H "Accept: application/json" -d "{\"title\":\"Test Document\",\"body\":\"Laravel 12 provides routing, queues, events, and real-time features.\"}"
```

#### 3. Streaming Request
```powershell
curl.exe --% -N -H "Authorization: Bearer YOUR_TOKEN" http://127.0.0.1:8000/api/documents/{id}/summary/stream
```

---

### Example Streaming Output
```text
data: {"status":"processing","chunk":"Laravel 12 introduces a comprehensive suite "}

data: {"status":"processing","chunk":"of features specifically designed to empower "}

data: {"status":"processing","chunk":"the development of scalable asynchronous applications. "}

data: {"status":"processing","chunk":"At its core, the framework integrates "}

data: {"status":"processing","chunk":"queues, events, listeners, policies, and server- "}

data: {"status":"completed","summary":"Laravel 12 introduces a comprehensive suite of features specifically designed to empower the development of scalable asynchronous applications. At its core, the framework integrates queues, events, listeners, policies, and server-"}
```
