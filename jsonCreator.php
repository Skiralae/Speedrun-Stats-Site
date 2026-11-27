<!DOCTYPE html>
<html>
<body>

<?php
$servername = "localhost";
$username = "root";  //user name
$password = "Database15K00l!";  //password used to login MySQL server
$dbname = "Speedrun_Stats";
$api_key = "577842e26215dc43e3150c0ca82f83e8e84ba650c0b33326e05364465476dba5"; //I am aware I shouldn't normally expose this, but I made the account just for this project

//function to fetch front cover art from speedrun.com
function getCoverArtUrl($gameTitle) {
    $cleanTitle = trim(preg_replace('/\s*\([^)]*\)/', '', $gameTitle)); //I had the regex generated

    $queryParams = http_build_query([
        'name' => trim($gameTitle),
        'max'  => 5 // Check up to 5 closest matches
    ]);

    $url = "https://www.speedrun.com/api/v1/games?" . $queryParams;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    //speedrun.com API docs say to use a descriptive user agent
    curl_setopt($ch, CURLOPT_USERAGENT, 'SpeedrunUniqueStatsSite/1.0');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    //check for network or cURL errors
    if ($response === false) {
        echo "cURL Error for '{$gameTitle}': {$curlError}<br>";
        return null;
    }

    //check for rate limiting (HTTP 429)
    if ($httpCode === 429) {
        echo "RATE LIMITED (HTTP 429) on '{$gameTitle}'! Slow down requests or wait a minute.<br>";
        return null;
    }

    //other
    if ($httpCode !== 200) {
        echo "HTTP Error {$httpCode} for '{$gameTitle}': " . htmlspecialchars($response) . "<br>";
        return null;
    }

    $json = json_decode($response, true);
    $games = $json['data'] ?? [];

    if (empty($games)) {
        return null;
    }

    //prefer an exact title match first, otherwise fall back to the top search result
    $bestMatch = $games[0];
    foreach ($games as $game) {
        $internationalName = $game['names']['international'] ?? '';
        if (strcasecmp(trim($internationalName), trim($gameTitle)) === 0) {
            $bestMatch = $game;
            break;
        }
    }

    //extract the cover URI
    return $bestMatch['assets']['cover-large']['uri']
        ?? $bestMatch['assets']['cover-medium']['uri']
        ?? null;
}

//function to fetch a player's pfp from speedrun.com
function getPlayerIconUrl($playerName) {
    $cleanName = trim($playerName);

    $queryParams = http_build_query([
        'name' => $cleanName,
        'max'  => 5 // Check up to 5 closest matches
    ]);

    $url = "https://www.speedrun.com/api/v1/users?" . $queryParams;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'SpeedrunStatsSite/1.0');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    //check for network or cURL errors
    if ($response === false) {
        echo "cURL Error for '{$playerName}': {$curlError}<br>";
        return null;
    }

    //check for rate limiting (HTTP 429)
    if ($httpCode === 429) {
        echo "RATE LIMITED (HTTP 429) on '{$playerName}'! Slow down requests or wait a minute.<br>";
        return null;
    }

    //other
    if ($httpCode !== 200) {
        echo "HTTP Error {$httpCode} for '{$playerName}': " . htmlspecialchars($response) . "<br>";
        return null;
    }

    $json = json_decode($response, true);
    $users = $json['data'] ?? [];

    if (empty($users)) {
        return null;
    }

    //exact username match first, otherwise top search result
    $bestMatch = $users[0];
    foreach ($users as $user) {
        $internationalName = $user['names']['international'] ?? '';
        if (strcasecmp(trim($internationalName), $cleanName) === 0) {
            $bestMatch = $user;
            break;
        }
    }

    //extract the user's profile avatar URI
    return $bestMatch['assets']['image']['uri']
        ?? $bestMatch['assets']['icon']['uri']
        ?? null;
}



// create connection
$conn = new mysqli($servername, $username, $password, $dbname);

//check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

//UC8
//Games with most runs
//

$sql = "SELECT 
            g.gameName,
            COUNT(r.runId) AS totalRuns
        FROM Games_data g
        JOIN Runs_data r ON g.gameId = r.gameId
        GROUP BY g.gameId, g.gameName
        ORDER BY totalRuns DESC
        LIMIT 8";

//prepare statement
$stmt = $conn->prepare($sql);
$conn->set_charset("utf8mb4"); //just to prevent errors when encoding json
$data = []; //assoc array to store the results in

if ($stmt) {
    //do the query
    $stmt->execute();

    //get the results
    $result = $stmt->get_result();

    //assoc array to encode into json
    while ($row = $result->fetch_assoc()) {
        $row['cover_art'] = getCoverArtUrl($row['gameName']);
        $data[] = $row;
    }

    //encode into json
    $json_to_save = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    //save the json in the same directory
    $filePath = __DIR__ . '/most_runs.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "most_runs.json saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
}

//UC5
//players with the most CURRENT records (copy pasted from below mostly)
//

$sql = "SELECT 
    u.userid,
    u.username,
    top_players.gamesOnLeaderboard
    FROM (
    SELECT 
        players AS userid,
        COUNT(DISTINCT gameId) AS gamesOnLeaderboard
    FROM Runs_data
    WHERE place = 1 
      AND players IS NOT NULL 
      AND players != ''
    GROUP BY players
    ORDER BY gamesOnLeaderboard DESC
    LIMIT 8
    ) AS top_players
    JOIN Users_data u ON u.userid = top_players.userid
    ORDER BY top_players.gamesOnLeaderboard DESC;";
//boy howdy do I despise this query, but the simple way takes so long it times out

//prepare statement
$stmt = $conn->prepare($sql);
$conn->set_charset("utf8mb4"); //just to prevent errors when encoding json
$data = []; //assoc array to store the results in

if ($stmt) {
    //do the query
    $stmt->execute();

    //get the results
    $result = $stmt->get_result();

    //assoc array to encode into json
    while ($row = $result->fetch_assoc()) {
        $row['player_art'] = getPlayerIconUrl($row['username']);
        $data[] = $row;
    }

    //encode into json
    $json_to_save = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    //save the json in the same directory
    $filePath = __DIR__ . '/most_records.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "most_records.json file saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
}

//UC7
//players with most that are placed
//

$sql = "SELECT 
    u.userid,
    u.username,
    top_players.gamesOnLeaderboard
    FROM (
    SELECT 
        players AS userid,
        COUNT(DISTINCT gameId) AS gamesOnLeaderboard
    FROM Runs_data
    WHERE place IS NOT NULL 
      AND players IS NOT NULL 
      AND players != ''
    GROUP BY players
    ORDER BY gamesOnLeaderboard DESC
    LIMIT 8
    ) AS top_players
    JOIN Users_data u ON u.userid = top_players.userid
    ORDER BY top_players.gamesOnLeaderboard DESC;";
//boy howdy do I despise this query, but the simple way takes so long it times out

//prepare statement
$stmt = $conn->prepare($sql);
$conn->set_charset("utf8mb4"); //just to prevent errors when encoding json
$data = []; //assoc array to store the results in

if ($stmt) {
    //do the query
    $stmt->execute();

    //get the results
    $result = $stmt->get_result();

    //assoc array to encode into json
    while ($row = $result->fetch_assoc()) {
        $row['player_art'] = getPlayerIconUrl($row['username']);
        $data[] = $row;
    }

    //encode into json
    $json_to_save = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    //save the json in the same directory
    $filePath = __DIR__ . '/most_leaderboards.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "most_leaderboards.json file saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
}

//UC10
//Games with most runs
//

$sql = "SELECT 
            g.gameName,
            COUNT(r.runId) AS totalRuns
        FROM Games_data g
        JOIN Runs_data r ON g.gameId = r.gameId
        GROUP BY g.gameId, g.gameName
        ORDER BY totalRuns DESC
        LIMIT 8";

//prepare statement
$stmt = $conn->prepare($sql);
$conn->set_charset("utf8mb4"); //just to prevent errors when encoding json
$data = []; //assoc array to store the results in

if ($stmt) {
    //do the query
    $stmt->execute();

    //get the results
    $result = $stmt->get_result();

    //assoc array to encode into json
    while ($row = $result->fetch_assoc()) {
        $row['cover_art'] = getCoverArtUrl($row['gameName']);
        $data[] = $row;
    }

    //encode into json
    $json_to_save = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    //save the json in the same directory
    $filePath = __DIR__ . '/most_runs.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "most_runs.json saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
}


//close the connection
$conn->close();
?>
</body>
</html>