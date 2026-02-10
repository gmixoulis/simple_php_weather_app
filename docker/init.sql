CREATE TABLE IF NOT EXISTS weather_readings (

    id INT AUTO_INCREMENT PRIMARY KEY,
    location VARCHAR(255) NOT NULL,
    source VARCHAR(50) NOT NULL,
    date DATE NOT NULL,
    temperature_avg DECIMAL(5,2),
    precipitation_total DECIMAL(5,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reading (location,source,date)
);

CREATE TABLE IF NOT EXISTS locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    lat DECIMAL(10, 4) NOT NULL,
    lon DECIMAL(10, 4) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS apis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    url_template VARCHAR(2048) NOT NULL,
    api_key VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed initial data if empty
INSERT IGNORE INTO locations (name, lat, lon) VALUES 
('Athens', 37.9838, 23.7275),
('Thessaloniki', 40.6401, 22.9444);

INSERT IGNORE INTO apis (name, url_template, api_key) VALUES 
('Open-Meteo', 'https://api.open-meteo.com/v1/forecast?latitude={lat}&longitude={lon}&daily=temperature_2m_mean,precipitation_sum&timezone=auto', NULL),
('WeatherAPI', 'http://api.weatherapi.com/v1/forecast.json?key={key}&q={lat},{lon}&days=3&aqi=no&alerts=no', ('${WEATHER_API_KEY}'));
