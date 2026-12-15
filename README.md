# MealTube

A full-stack web application that helps users find YouTube videos tailored to their meal length and favorite genre, featuring session-based authentication, saved search history, and a server-side YouTube Data API v3 proxy.

---

## Features

- **Duration & Genre Filtering**: Match videos to meal times (`5-15 mins`, `15-20 mins`, `20+ mins`) across genres (`Gaming`, `Food`, `Video Essay`, `Audio Commentary`, `Podcast`).
- **Authentication & Session Security**:
  - Account registration and login backed by `password_hash()` / `password_verify()`.
  - Session regeneration (`session_regenerate_id(true)`) on login/signup and route protection redirecting unauthenticated users to `login.html`.
- **Recent Search History**: Saves each user's search preferences to MySQL and surfaces recent searches as one-click chips.
- **Server-Side YouTube Proxy**: Keeps the YouTube Data API v3 key off the client by proxying searches through `search_videos.php`.
- **XSS-Safe Video Embeds**: Escapes video titles before rendering and embeds via `youtube-nocookie.com`.

---

## Tech Stack

- **Frontend**: HTML5, CSS3 (Glassmorphism UI & keyframe animations), Vanilla JavaScript (`fetch`, `async`/`await`)
- **Backend**: PHP 8.x (`mysqli` prepared statements, cURL, PHP sessions)
- **Database**: MySQL 8.x (`users` and `user_preferences` with cascading foreign key)
- **External API**: YouTube Data API v3

---

## Project Structure

```text
mealvidz/
├── config.example.php      # Template for DB and API credentials
├── database/
│   └── schema.sql          # MySQL database and table definitions
├── db_connect.php          # MySQLi connection using config.php
├── get_preferences.php     # Returns the logged-in user's last 5 searches
├── get_user.php            # Returns current session authentication status
├── index.html              # Main video finder UI (auth-guarded)
├── index.php               # Entry router (redirects to login.html or index.html)
├── login.html              # Login UI
├── login.php               # Login endpoint
├── logout.php              # Session teardown endpoint
├── save_preferences.php    # Saves validated user search preferences
├── search_videos.php       # Server-side proxy for YouTube Data API v3
├── signup.html             # Registration UI
├── signup.php              # Registration endpoint
├── .gitignore              # Excludes config.php, logs, and OS/IDE files
└── LICENSE                 # MIT License
```

---

## Getting Started

### Prerequisites

- PHP 8.1+ with `mysqli`, `curl`, and `openssl` extensions enabled
- MySQL 8.0+ (or MariaDB)
- A Google Cloud project with **YouTube Data API v3** enabled

### Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/<your-username>/mealvidz.git
   cd mealvidz
   ```

2. **Initialize the database**
   ```bash
   mysql -u root -p < database/schema.sql
   ```

3. **Configure credentials**
   Copy `config.example.php` to `config.php` and fill in your MySQL credentials and YouTube API key (or provide them via environment variables `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `YOUTUBE_API_KEY`):
   ```bash
   cp config.example.php config.php
   ```

4. **Start the development server**
   ```bash
   php -S localhost:8000
   ```

5. **Open the app**
   Visit [http://localhost:8000/](http://localhost:8000/). Unauthenticated users are directed to `login.html` / `signup.html` and routed to `index.html` after signing in.

---

## API Endpoints

| Endpoint | Method | Auth Required | Description |
| :--- | :--- | :--- | :--- |
| `/signup.php` | `POST` | No | Registers a new user with hashed password and starts a session |
| `/login.php` | `POST` | No | Verifies credentials, regenerates session ID, and sets session cookie |
| `/logout.php` | `POST` / `GET` | No | Destroys the active session and clears the session cookie |
| `/get_user.php` | `GET` | No | Checks whether a user session is active |
| `/save_preferences.php` | `POST` | Yes | Stores validated `genre` and `duration` for the logged-in user |
| `/get_preferences.php` | `GET` | Yes | Retrieves the 5 most recent preferences for the logged-in user |
| `/search_videos.php` | `GET` | No | Queries YouTube Data API v3 for videos matching `genre` and `duration` |

---

## License

This project is licensed under the MIT License — see the [LICENSE](LICENSE) file for details.
