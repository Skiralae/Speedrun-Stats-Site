<!DOCTYPE html>
<html>
<body>

<?php
$servername = "localhost";
$username = "root";  //user name
$password = "Database15K00l!";  //password used to login MySQL server
$dbname = "Speedrun_Stats";

set_time_limit(0); // Unlimited execution time (or pass 300 for 5 minutes)
ini_set('max_execution_time', 0);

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
    curl_setopt($ch, CURLOPT_USERAGENT, 'School Project to Show Stats');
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

    sleep(1);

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
    curl_setopt($ch, CURLOPT_USERAGENT, 'School Project to Show Stats');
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

    sleep(1);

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

//UC1
//Games with most record breaks
//

//found a way to not need to use escape characters 
$sql = <<<'SQL'
-- need a bunch of subqueries, since "place" only tracks the leaderboard placement as of pulling the data
-- this query is functionally equivelent to just selecting all the games and manually creating an algorithm to check when records are broken
WITH verifiedRuns AS (
	-- prepare the raw rows so we can do something with them
  SELECT 
    r.gameId,
    r.categoryId,
    COALESCE(r.levelId, '') AS lvlId,
    -- double checking no inconsistency between NULL and '' (coalesce is like elvis operator/python or)
    -- extract the variableId and valueId from 'wle6k486=81005w1v'
    SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', 1) AS rawVarId,
    SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', -1) AS rawValId,
    r.players,
    r.primaryTime,
    -- use completion date when possible, otherwise verified date
    -- treat '0000-00-00' as NULL so it falls back to verifiedDate
    COALESCE(
      CASE WHEN r.`date` >= '1990-01-01' THEN CAST(r.`date` AS DATETIME) END,
      CASE WHEN r.verifiedDate >= '1990-01-01' THEN r.verifiedDate END
    ) AS runTime
  FROM Runs_data r
  -- drop incomplete runs
  WHERE r.primaryTime IS NOT NULL
  AND REGEXP_REPLACE(COALESCE(r.players, ''), '[[:space:]]+', '') NOT IN ('', '[]')
    -- drop rows where BOTH date and verifiedDate are '0000-00-00' or NULL
    AND (
      r.`date` >= '1990-01-01'
      OR r.verifiedDate >= '1990-01-01'
    )
  AND r.players IS NOT NULL 
    AND TRIM(r.players) != ''
    AND COALESCE(
      CASE WHEN r.`date` >= '1990-01-01' THEN CAST(r.`date` AS DATETIME) END,
      CASE WHEN r.verifiedDate >= '1990-01-01' THEN r.verifiedDate END
    ) IS NOT NULL
),
-- variables are used both for sub-categories and things like language, we only want subcategories
filteredSubCats AS (
  SELECT 
    vr.gameId,
    vr.categoryId,
    vr.lvlId,
    -- only keep the valueId if the variable is actually a sub-category (isSubCategory = 1)
    CASE WHEN v.isSubCategory = 1 THEN vr.rawValId ELSE '' END AS subCatValId,
    vr.players,
    vr.primaryTime,
    vr.runTime
  FROM verifiedRuns vr
  LEFT JOIN Variables_data v 
    ON vr.rawVarId = v.variableId
), -- isolate each leaderboard, walk through chronologicaly to check the world record at the time
runningBest AS (
  SELECT 
    *,
    MIN(primaryTime) OVER (
      PARTITION BY gameId, categoryId, lvlId, subCatValId
      ORDER BY runTime ASC, primaryTime DESC
      ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
    ) AS wrAtTheTime
  FROM filteredSubCats
),
-- filter out all non-records
wrHistory AS (
  SELECT 
    gameId,
    categoryId,
    lvlId,
    subCatValId,
    players,
    primaryTime AS wrTime,
    runTime AS wrStart,
    -- look ahead one row on above when possible, if there is another row the current time becomes wrEnd
    LEAD(runTime, 1, NOW()) OVER (
      PARTITION BY gameId, categoryId, lvlId, subCatValId
      ORDER BY runTime ASC, primaryTime DESC
    ) AS wrEnd
  FROM runningBest
  -- discard runs that didn't actually break the record
  WHERE primaryTime = wrAtTheTime
)
-- the actual final query that calculates how long it was held!!!
SELECT 
    w.gameId,
    g.gameName,
    COUNT(*) AS totalWrsSet
FROM runningBest w
    LEFT JOIN Games_data g 
    ON w.gameId = g.gameId
WHERE w.primaryTime = w.wrAtTheTime
GROUP BY 
    w.gameId,
    g.gameName
ORDER BY totalWrsSet DESC
LIMIT 8;
SQL;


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
    $filePath = __DIR__ . '/most_game_records.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "most_game_records.json file saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
}

//UC2
//Best Runs
//

//I thought I hated that other query....
$sql = "WITH rankedRuns AS (
    SELECT 
      r.gameId,
      r.categoryId,
      -- table has '' instead of null still (sorry)
      COALESCE(r.levelId, '') AS lvlId,
      COALESCE(
        CASE WHEN v.isSubCategory = 1 THEN SUBSTRING_INDEX(r.variablesAndValues, '=', -1) END, 
        ''
      ) AS subCatValId,
      r.place,
      r.players,
      r.primaryTime
    FROM Runs_data r
    -- I hate how the categories work
    INNER JOIN Categories_data c 
      ON r.categoryId = c.categoryId
    LEFT JOIN Variables_data v 
      ON SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', 1) = v.variableId
    WHERE r.place IN (1, 2)
      AND c.type = 'per-game' -- uses on Categories_data instead of guessing levelId
      AND r.primaryTime IS NOT NULL
  )
  SELECT 
    g.gameName,
    c.categoryName,
    val.label AS subCategoryLabel,
    COALESCE(u.username, r1.players) AS wrHolder,
    r1.primaryTime AS firstPlaceSec,
    MIN(r2.primaryTime) AS secondPlaceSec,
    ROUND(MIN(r2.primaryTime) - r1.primaryTime, 2) AS leadMarginSec,
    ROUND(((MIN(r2.primaryTime) - r1.primaryTime) / MIN(r2.primaryTime)) * 100, 2) AS pctFasterThanSecond
  FROM rankedRuns r1
  INNER JOIN rankedRuns r2 
    ON r1.gameId = r2.gameId 
    AND r1.categoryId = r2.categoryId
    AND r1.lvlId = r2.lvlId
    AND r1.subCatValId = r2.subCatValId
    -- make this human readable
  LEFT JOIN Games_data g ON r1.gameId = g.gameId
  LEFT JOIN Categories_data c ON r1.categoryId = c.categoryId
  LEFT JOIN Users_data u ON r1.players = u.userid
  LEFT JOIN Values_data val ON r1.subCatValId = val.valueId
  WHERE r1.place = 1
    AND r2.place = 2
    AND r2.primaryTime > 0
  GROUP BY 
    g.gameName, 
    c.categoryName, 
    val.label,
    wrHolder, 
    r1.primaryTime
  ORDER BY pctFasterThanSecond DESC
  LIMIT 8;";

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
    $filePath = __DIR__ . '/best_runs.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "best_runs.json saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
}

//UC3
//Worst Runs
//

//I thought I hated that other query....
$sql = "WITH rankedRuns AS (
    SELECT 
      r.gameId,
      r.categoryId,
      COALESCE(r.levelId, '') AS lvlId,
      COALESCE(
        CASE WHEN v.isSubCategory = 1 THEN SUBSTRING_INDEX(r.variablesAndValues, '=', -1) END, 
        ''
      ) AS subCatValId,
      r.place,
      r.players,
      r.primaryTime,
      -- Rank from slowest (1) to fastest (N) per leaderboard
      ROW_NUMBER() OVER (
        PARTITION BY 
          r.gameId, 
          r.categoryId, 
          COALESCE(r.levelId, ''), 
          COALESCE(CASE WHEN v.isSubCategory = 1 THEN SUBSTRING_INDEX(r.variablesAndValues, '=', -1) END, '')
        ORDER BY r.primaryTime DESC
      ) AS reverseRank
    FROM Runs_data r
    INNER JOIN Categories_data c 
      ON r.categoryId = c.categoryId
    LEFT JOIN Variables_data v 
      ON SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', 1) = v.variableId
    WHERE r.place > 0 -- exclude obsoleted/unranked runs (place = 0)
      AND c.type = 'per-game'
      AND r.primaryTime IS NOT NULL
  )
  SELECT 
    g.gameName,
    c.categoryName,
    val.label AS subCategoryLabel,
    COALESCE(u.username, r1.players) AS lastPlaceRunner,
    r1.place AS lastPlaceRank,
    r1.primaryTime AS worstTimeSec,
    r2.primaryTime AS secondWorstTimeSec,
    ROUND(r1.primaryTime - r2.primaryTime, 2) AS slowerMarginSec,
    ROUND(((r1.primaryTime - r2.primaryTime) / r2.primaryTime) * 100, 2) AS pctSlowerThanSecondWorst
  FROM rankedRuns r1
  INNER JOIN rankedRuns r2 
    ON r1.gameId = r2.gameId 
    AND r1.categoryId = r2.categoryId
    AND r1.lvlId = r2.lvlId
    AND r1.subCatValId = r2.subCatValId
  LEFT JOIN Games_data g ON r1.gameId = g.gameId
  LEFT JOIN Categories_data c ON r1.categoryId = c.categoryId
  LEFT JOIN Users_data u ON r1.players = u.userid
  LEFT JOIN Values_data val ON r1.subCatValId = val.valueId
  WHERE r1.reverseRank = 1
    AND r2.reverseRank = 2
    AND r1.place > r2.place -- guarantees last place is lowkirkenuinely ranked below second-to-last
    AND r1.place >= 5 -- need at least 5 runners so 2-player boards don't dominate
    AND r2.primaryTime > 0
  ORDER BY pctSlowerThanSecondWorst DESC
  LIMIT 8;";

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
    $filePath = __DIR__ . '/worst_runs.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "worst_runs.json saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
}

//UC4
//Fastest Record Breaks
//Thankfull I just needed to change the sort order from UC10

//found a way to not need to use escape characters 
$sql = <<<'SQL'
-- need a bunch of subqueries, since "place" only tracks the leaderboard placement as of pulling the data
-- this query is functionally equivelent to just selecting all the games and manually creating an algorithm to check when records are broken
WITH verifiedRuns AS (
	-- prepare the raw rows so we can do something with them
  SELECT 
    r.gameId,
    r.categoryId,
    COALESCE(r.levelId, '') AS lvlId,
    -- double checking no inconsistency between NULL and '' (coalesce is like elvis operator/python or)
    -- extract the variableId and valueId from 'wle6k486=81005w1v'
    SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', 1) AS rawVarId,
    SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', -1) AS rawValId,
    r.players,
    r.primaryTime,
    -- use completion date when possible, otherwise verified date
    -- treat '0000-00-00' as NULL so it falls back to verifiedDate
    COALESCE(
      CASE WHEN r.`date` >= '1990-01-01' THEN CAST(r.`date` AS DATETIME) END,
      CASE WHEN r.verifiedDate >= '1990-01-01' THEN r.verifiedDate END
    ) AS runTime
  FROM Runs_data r
  -- drop incomplete runs
  WHERE r.primaryTime IS NOT NULL
  AND REGEXP_REPLACE(COALESCE(r.players, ''), '[[:space:]]+', '') NOT IN ('', '[]')
    -- drop rows where BOTH date and verifiedDate are '0000-00-00' or NULL
    AND (
      r.`date` >= '1990-01-01'
      OR r.verifiedDate >= '1990-01-01'
    )
  AND r.players IS NOT NULL 
    AND TRIM(r.players) != ''
    AND COALESCE(
      CASE WHEN r.`date` >= '1990-01-01' THEN CAST(r.`date` AS DATETIME) END,
      CASE WHEN r.verifiedDate >= '1990-01-01' THEN r.verifiedDate END
    ) IS NOT NULL
),
-- variables are used both for sub-categories and things like language, we only want subcategories
filteredSubCats AS (
  SELECT 
    vr.gameId,
    vr.categoryId,
    vr.lvlId,
    -- only keep the valueId if the variable is actually a sub-category (isSubCategory = 1)
    CASE WHEN v.isSubCategory = 1 THEN vr.rawValId ELSE '' END AS subCatValId,
    vr.players,
    vr.primaryTime,
    vr.runTime
  FROM verifiedRuns vr
  LEFT JOIN Variables_data v 
    ON vr.rawVarId = v.variableId
), -- isolate each leaderboard, walk through chronologicaly to check the world record at the time
runningBest AS (
  SELECT 
    *,
    MIN(primaryTime) OVER (
      PARTITION BY gameId, categoryId, lvlId, subCatValId
      ORDER BY runTime ASC, primaryTime DESC
      ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
    ) AS wrAtTheTime
  FROM filteredSubCats
),
-- filter out all non-records
wrHistory AS (
  SELECT 
    gameId,
    categoryId,
    lvlId,
    subCatValId,
    players,
    primaryTime AS wrTime,
    runTime AS wrStart,
    -- look ahead one row on above when possible, if there is another row the current time becomes wrEnd
    LEAD(runTime, 1, NOW()) OVER (
      PARTITION BY gameId, categoryId, lvlId, subCatValId
      ORDER BY runTime ASC, primaryTime DESC
    ) AS wrEnd
  FROM runningBest
  -- discard runs that didn't actually break the record
  WHERE primaryTime = wrAtTheTime
)
-- the actual final query that calculates how long it was held!!!
SELECT 
  p.singlePlayerId AS playerId,
  COALESCE(u.username, p.singlePlayerId) AS playerUsername,
  g.gameName,
  c.categoryName,
  l.levelName,
  val.label AS subCategoryLabel,
  COUNT(*) AS totalWrsSet,
  SUM(TIMESTAMPDIFF(SECOND, w.wrStart, w.wrEnd)) AS totalTimeHeld
FROM wrHistory w
-- supports both single IDs ('qjn6ddxm') and comma-separated co-op IDs ('id1,id2')
CROSS JOIN JSON_TABLE(
  CONCAT(
    '["', 
    REPLACE(
      TRIM(BOTH ',' FROM REGEXP_REPLACE(COALESCE(w.players, ''), '[[:space:]]+', '')), 
      ',', 
      '","'
    ), 
    '"]'
  ),
  '$[*]' COLUMNS (singlePlayerId VARCHAR(50) PATH '$')
) AS p
LEFT JOIN Users_data u 
  ON u.userid = p.singlePlayerId
-- drop any leftover empty strings if a row had ',,' or only ','
LEFT JOIN Games_data g 
  ON w.gameId = g.gameId
LEFT JOIN Categories_data c 
  ON w.categoryId = c.categoryId
LEFT JOIN Levels_data l 
  ON w.lvlId = l.levelId
LEFT JOIN Values_data val 
  ON w.subCatValId = val.valueId
WHERE p.singlePlayerId != ''
GROUP BY 
  playerId,
  playerUsername,
  g.gameName,
  c.categoryName,
  l.levelName,
  val.label
ORDER BY totalTimeHeld ASC
LIMIT 8;
SQL;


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
        $row['player_art'] = getPlayerIconUrl($row['playerUsername']);
        $data[] = $row;
    }

    //encode into json
    $json_to_save = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    //save the json in the same directory
    $filePath = __DIR__ . '/shortest_record.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "shortest_record.json file saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
}

//UC5
//Games with least IGT
//

$sql = "SELECT 
    g.gameName,
    c.categoryName,
    l.levelName,
    val.label AS subCategoryLabel,
    COUNT(*) AS sampleRuns,
    ROUND(AVG(r.realTime), 2) AS avgRealTimeSec,
    ROUND(AVG(r.inGameTime), 2) AS avgInGameTimeSec,
    ROUND(AVG(r.realTime - r.inGameTime), 2) AS avgGapSec,
    ROUND(AVG((r.realTime - r.inGameTime) / r.realTime) * 100, 2) AS pctNonGameplayTime
FROM Runs_data r
    LEFT JOIN Games_data g 
    ON r.gameId = g.gameId
    LEFT JOIN Categories_data c 
    ON r.categoryId = c.categoryId
    LEFT JOIN Levels_data l 
    ON r.levelId = l.levelId
    LEFT JOIN Variables_data v 
    ON SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', 1) = v.variableId
    LEFT JOIN Values_data val 
    ON (CASE WHEN v.isSubCategory = 1 THEN SUBSTRING_INDEX(r.variablesAndValues, '=', -1) END) = val.valueId
WHERE 
    r.realTime > 60 -- exclude sub-minute categories so 1s = 90% doesn't skew results
    AND r.inGameTime > 0
    AND r.realTime > r.inGameTime
GROUP BY 
    g.gameName, 
    c.categoryName, 
    l.levelName,
    val.label
HAVING sampleRuns >= 3
    AND avgInGameTimeSec > 0
ORDER BY pctNonGameplayTime DESC
LIMIT 8;";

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
    $filePath = __DIR__ . '/most_menus.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "most_menus.json saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
}

//UC7
//Players with most records (All Time)
//Thankfull I just needed to change the sort order from UC10

//found a way to not need to use escape characters 
$sql = <<<'SQL'
-- need a bunch of subqueries, since "place" only tracks the leaderboard placement as of pulling the data
-- this query is functionally equivelent to just selecting all the games and manually creating an algorithm to check when records are broken
WITH verifiedRuns AS (
	-- prepare the raw rows so we can do something with them
  SELECT 
    r.gameId,
    r.categoryId,
    COALESCE(r.levelId, '') AS lvlId,
    -- double checking no inconsistency between NULL and '' (coalesce is like elvis operator/python or)
    -- extract the variableId and valueId from 'wle6k486=81005w1v'
    SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', 1) AS rawVarId,
    SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', -1) AS rawValId,
    r.players,
    r.primaryTime,
    -- use completion date when possible, otherwise verified date
    -- treat '0000-00-00' as NULL so it falls back to verifiedDate
    COALESCE(
      CASE WHEN r.`date` >= '1990-01-01' THEN CAST(r.`date` AS DATETIME) END,
      CASE WHEN r.verifiedDate >= '1990-01-01' THEN r.verifiedDate END
    ) AS runTime
  FROM Runs_data r
  -- drop incomplete runs
  WHERE r.primaryTime IS NOT NULL
  AND REGEXP_REPLACE(COALESCE(r.players, ''), '[[:space:]]+', '') NOT IN ('', '[]')
    -- drop rows where BOTH date and verifiedDate are '0000-00-00' or NULL
    AND (
      r.`date` >= '1990-01-01'
      OR r.verifiedDate >= '1990-01-01'
    )
  AND r.players IS NOT NULL 
    AND TRIM(r.players) != ''
    AND COALESCE(
      CASE WHEN r.`date` >= '1990-01-01' THEN CAST(r.`date` AS DATETIME) END,
      CASE WHEN r.verifiedDate >= '1990-01-01' THEN r.verifiedDate END
    ) IS NOT NULL
),
-- variables are used both for sub-categories and things like language, we only want subcategories
filteredSubCats AS (
  SELECT 
    vr.gameId,
    vr.categoryId,
    vr.lvlId,
    -- only keep the valueId if the variable is actually a sub-category (isSubCategory = 1)
    CASE WHEN v.isSubCategory = 1 THEN vr.rawValId ELSE '' END AS subCatValId,
    vr.players,
    vr.primaryTime,
    vr.runTime
  FROM verifiedRuns vr
  LEFT JOIN Variables_data v 
    ON vr.rawVarId = v.variableId
), -- isolate each leaderboard, walk through chronologicaly to check the world record at the time
runningBest AS (
  SELECT 
    *,
    MIN(primaryTime) OVER (
      PARTITION BY gameId, categoryId, lvlId, subCatValId
      ORDER BY runTime ASC, primaryTime DESC
      ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
    ) AS wrAtTheTime
  FROM filteredSubCats
),
-- filter out all non-records
wrHistory AS (
  SELECT 
    gameId,
    categoryId,
    lvlId,
    subCatValId,
    players,
    primaryTime AS wrTime,
    runTime AS wrStart,
    -- look ahead one row on above when possible, if there is another row the current time becomes wrEnd
    LEAD(runTime, 1, NOW()) OVER (
      PARTITION BY gameId, categoryId, lvlId, subCatValId
      ORDER BY runTime ASC, primaryTime DESC
    ) AS wrEnd
  FROM runningBest
  -- discard runs that didn't actually break the record
  WHERE primaryTime = wrAtTheTime
)
-- the actual final query that calculates how long it was held!!!
SELECT 
  p.singlePlayerId AS playerId,
  COALESCE(u.username, p.singlePlayerId) AS playerUsername,
  g.gameName,
  c.categoryName,
  l.levelName,
  val.label AS subCategoryLabel,
  COUNT(*) AS totalWrsSet,
  SUM(TIMESTAMPDIFF(SECOND, w.wrStart, w.wrEnd)) AS totalTimeHeld
FROM wrHistory w
-- supports both single IDs ('qjn6ddxm') and comma-separated co-op IDs ('id1,id2')
CROSS JOIN JSON_TABLE(
  CONCAT(
    '["', 
    REPLACE(
      TRIM(BOTH ',' FROM REGEXP_REPLACE(COALESCE(w.players, ''), '[[:space:]]+', '')), 
      ',', 
      '","'
    ), 
    '"]'
  ),
  '$[*]' COLUMNS (singlePlayerId VARCHAR(50) PATH '$')
) AS p
LEFT JOIN Users_data u 
  ON u.userid = p.singlePlayerId
-- drop any leftover empty strings if a row had ',,' or only ','
LEFT JOIN Games_data g 
  ON w.gameId = g.gameId
LEFT JOIN Categories_data c 
  ON w.categoryId = c.categoryId
LEFT JOIN Levels_data l 
  ON w.lvlId = l.levelId
LEFT JOIN Values_data val 
  ON w.subCatValId = val.valueId
WHERE p.singlePlayerId != ''
GROUP BY 
  playerId,
  playerUsername,
  g.gameName,
  c.categoryName,
  l.levelName,
  val.label
ORDER BY totalWrsSet DESC
LIMIT 8;
SQL;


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
        $row['player_art'] = getPlayerIconUrl($row['playerUsername']);
        $data[] = $row;
    }

    //encode into json
    $json_to_save = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    //save the json in the same directory
    $filePath = __DIR__ . '/most_records_ever.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "most_records_ever.json file saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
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

//UC6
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
//players with longest unbroken record
//

//found a way to not need to use escape characters 
$sql = <<<'SQL'
-- need a bunch of subqueries, since "place" only tracks the leaderboard placement as of pulling the data
-- this query is functionally equivelent to just selecting all the games and manually creating an algorithm to check when records are broken
WITH verifiedRuns AS (
	-- prepare the raw rows so we can do something with them
  SELECT 
    r.gameId,
    r.categoryId,
    COALESCE(r.levelId, '') AS lvlId,
    -- double checking no inconsistency between NULL and '' (coalesce is like elvis operator/python or)
    -- extract the variableId and valueId from 'wle6k486=81005w1v'
    SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', 1) AS rawVarId,
    SUBSTRING_INDEX(COALESCE(r.variablesAndValues, ''), '=', -1) AS rawValId,
    r.players,
    r.primaryTime,
    -- use completion date when possible, otherwise verified date
    -- treat '0000-00-00' as NULL so it falls back to verifiedDate
    COALESCE(
      CASE WHEN r.`date` >= '1990-01-01' THEN CAST(r.`date` AS DATETIME) END,
      CASE WHEN r.verifiedDate >= '1990-01-01' THEN r.verifiedDate END
    ) AS runTime
  FROM Runs_data r
  -- drop incomplete runs
  WHERE r.primaryTime IS NOT NULL
  AND REGEXP_REPLACE(COALESCE(r.players, ''), '[[:space:]]+', '') NOT IN ('', '[]')
    -- drop rows where BOTH date and verifiedDate are '0000-00-00' or NULL
    AND (
      r.`date` >= '1990-01-01'
      OR r.verifiedDate >= '1990-01-01'
    )
  AND r.players IS NOT NULL 
    AND TRIM(r.players) != ''
    AND COALESCE(
      CASE WHEN r.`date` >= '1990-01-01' THEN CAST(r.`date` AS DATETIME) END,
      CASE WHEN r.verifiedDate >= '1990-01-01' THEN r.verifiedDate END
    ) IS NOT NULL
),
-- variables are used both for sub-categories and things like language, we only want subcategories
filteredSubCats AS (
  SELECT 
    vr.gameId,
    vr.categoryId,
    vr.lvlId,
    -- only keep the valueId if the variable is actually a sub-category (isSubCategory = 1)
    CASE WHEN v.isSubCategory = 1 THEN vr.rawValId ELSE '' END AS subCatValId,
    vr.players,
    vr.primaryTime,
    vr.runTime
  FROM verifiedRuns vr
  LEFT JOIN Variables_data v 
    ON vr.rawVarId = v.variableId
), -- isolate each leaderboard, walk through chronologicaly to check the world record at the time
runningBest AS (
  SELECT 
    *,
    MIN(primaryTime) OVER (
      PARTITION BY gameId, categoryId, lvlId, subCatValId
      ORDER BY runTime ASC, primaryTime DESC
      ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
    ) AS wrAtTheTime
  FROM filteredSubCats
),
-- filter out all non-records
wrHistory AS (
  SELECT 
    gameId,
    categoryId,
    lvlId,
    subCatValId,
    players,
    primaryTime AS wrTime,
    runTime AS wrStart,
    -- look ahead one row on above when possible, if there is another row the current time becomes wrEnd
    LEAD(runTime, 1, NOW()) OVER (
      PARTITION BY gameId, categoryId, lvlId, subCatValId
      ORDER BY runTime ASC, primaryTime DESC
    ) AS wrEnd
  FROM runningBest
  -- discard runs that didn't actually break the record
  WHERE primaryTime = wrAtTheTime
)
-- the actual final query that calculates how long it was held!!!
SELECT 
  p.singlePlayerId AS playerId,
  COALESCE(u.username, p.singlePlayerId) AS playerUsername,
  g.gameName,
  c.categoryName,
  l.levelName,
  val.label AS subCategoryLabel,
  COUNT(*) AS totalWrsSet,
  SUM(TIMESTAMPDIFF(SECOND, w.wrStart, w.wrEnd)) AS totalTimeHeld
FROM wrHistory w
-- supports both single IDs ('qjn6ddxm') and comma-separated co-op IDs ('id1,id2')
CROSS JOIN JSON_TABLE(
  CONCAT(
    '["', 
    REPLACE(
      TRIM(BOTH ',' FROM REGEXP_REPLACE(COALESCE(w.players, ''), '[[:space:]]+', '')), 
      ',', 
      '","'
    ), 
    '"]'
  ),
  '$[*]' COLUMNS (singlePlayerId VARCHAR(50) PATH '$')
) AS p
LEFT JOIN Users_data u 
  ON u.userid = p.singlePlayerId
-- drop any leftover empty strings if a row had ',,' or only ','
LEFT JOIN Games_data g 
  ON w.gameId = g.gameId
LEFT JOIN Categories_data c 
  ON w.categoryId = c.categoryId
LEFT JOIN Levels_data l 
  ON w.lvlId = l.levelId
LEFT JOIN Values_data val 
  ON w.subCatValId = val.valueId
WHERE p.singlePlayerId != ''
GROUP BY 
  playerId,
  playerUsername,
  g.gameName,
  c.categoryName,
  l.levelName,
  val.label
ORDER BY totalTimeHeld DESC
LIMIT 8;
SQL;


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
        $row['player_art'] = getPlayerIconUrl($row['playerUsername']);
        $data[] = $row;
    }

    //encode into json
    $json_to_save = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    //save the json in the same directory
    $filePath = __DIR__ . '/longest_record.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "longest_record.json file saved successfully.";
    } else {
        echo "Error: Could not write to file. Check folder permissions.";
    }

    //close statement
    $stmt->close();
} else {
    echo "Query preparation failed: " . $conn->error;
}


//UC11
//Games with most total run time
//

$sql = "SELECT 
            g.gameName,
            SUM(r.primaryTime) AS totalTime
        FROM Games_data g
        JOIN Runs_data r ON g.gameId = r.gameId
        GROUP BY g.gameId, g.gameName
        ORDER BY totalTime DESC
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
    $filePath = __DIR__ . '/most_run_time.json';

    if (file_put_contents($filePath, $json_to_save) !== false) {
        echo "most_run_time.json saved successfully.";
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