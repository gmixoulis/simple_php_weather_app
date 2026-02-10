# Simple PHP Weather App

A lightweight, scalable weather application built with PHP and Docker. This app allows you to track weather conditions for multiple locations using various weather APIs.

## Features

*   **Multi-Location Support**: Add and track weather for any city (automatically geocoded).
*   **Dynamic API Sources**: Configure multiple weather API providers.
*   **Live Updates**: Background fetcher updates weather data every minute.
*   **Historical Data**: View past weather readings with pagination.
*   **Responsive Design**: Premium dark-mode UI that works on all devices.
*   **Data Management**: Easily clear all data for testing purposes.

## Workload Architecture

The application consists of two main components running in Docker containers:

1.  **Web Server (`web`)**:
    *   Hosts the PHP frontend (`index.php`) and handles user interactions.
    *   Manages "Add Location" and "Add API" forms.
    *   Displays weather data from the MySQL database.

2.  **Background Fetcher (`cron`)**:
    *   A dedicated service that runs indefinitely in the background.
    *   Executes `src/fetch.php` every **60 seconds**.
    *   Iterates through all configured Locations and APIs, fetches the latest forecast, and stores it in the database.

3.  **Database (`db`)**:
    *   MySQL 8.0 instance storing locations, APIs, and weather readings.

## How to Execute

### Prerequisites
*   Docker and Docker Compose installed on your system.

### Running the App

1.  **Clone/Download the repository**.
2.  **Start the application**:
    ```bash
    docker-compose up -d --build
    ```
3.  **Access the Dashboard**:
    Open your browser and navigate to: [http://localhost:8080](http://localhost:8080)

### Stopping the App
```bash
docker-compose down
```

## Development Status

> [!NOTE]
> **API Form Configuration**: The "Add API" feature is currently under active development. While you can add API sources key, some complex authentication methods or custom response parsing logic may still require manual adjustments in `src/fetch.php`.

## Project Structure
*   `src/`: PHP source code (index, header, footer, fetcher).
*   `docker/`: Database initialization scripts.
*   `docker-compose.yml`: Container orchestration configuration.
