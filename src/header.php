<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weather App</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header>
        <div class="header-content">
            <h1>Simple PHP Weather App</h1>

            <div class="forms-container">
                <!-- Add Location Form -->
                <div class="form-card">
                    <h2>Add Location</h2>
                    <form action="index.php" method="POST">
                        <input type="hidden" name="action" value="add_location">
                        <div class="form-group">
                            <label for="city">City Name</label>
                            <input type="text" id="city" name="city" placeholder="e.g. London" required>
                        </div>
                        <button type="submit">Add City</button>
                    </form>
                </div>

                <!-- Add API Form -->
                <div class="form-card">
                    <h2>Add Weather API</h2>
                    <form action="index.php" method="POST">
                        <input type="hidden" name="action" value="add_api">
                        <div class="form-group">
                            <label for="api_name">API Name</label>
                            <input type="text" id="api_name" name="api_name" placeholder="e.g. MyWeatherService"
                                required>
                        </div>
                        <div class="form-group">
                            <label for="url_template">URL Template</label>
                            <input type="text" id="url_template" name="url_template"
                                placeholder="http://api.com?lat={lat}&lon={lon}" required>
                        </div>
                        <div class="form-group">
                            <label for="api_key">API Key (Optional)</label>
                            <input type="text" id="api_key" name="api_key" placeholder="API Key">
                        </div>
                        <button type="submit">Add API Source</button>
                    </form>
                </div>
            </div>
        </div>
    </header>