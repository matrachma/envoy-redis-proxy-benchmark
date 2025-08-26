<?php
// benchmark.php - Updated for GETting a large key

if ($argc < 4) {
    echo "Usage: php benchmark.php <host> <port> <duration_seconds>\n";
    exit(1);
}

// --- 1. SETUP PHASE ---

$host = $argv[1];
$port = (int)$argv[2];
$duration = (int)$argv[3];
$dataFileName = 'big_value.txt';
$redisKey = 'big_key';

// Auto-generate a 1MB sample data file if it doesn't exist
if (!file_exists($dataFileName)) {
    echo "Generating sample data file ($dataFileName)...\n";
    $sampleData = str_repeat("0123456789abcdef", 65536); // Creates a ~1MB string
    file_put_contents($dataFileName, $sampleData);
}

// Load the data from the file
$bigValue = file_get_contents($dataFileName);
if ($bigValue === false) {
    echo "Error: Could not read data file.\n";
    exit(1);
}

// Connect once to set the key in Redis
echo "Connecting to $host:$port to set '$redisKey'...\n";
$setupRedis = new Redis();
try {
    $setupRedis->connect($host, $port, 2); // 2-second timeout for setup
    $setupRedis->set($redisKey, $bigValue);
    $setupRedis->close();
    echo "Successfully set key. Starting benchmark...\n";
} catch (RedisException $e) {
    echo "Error during setup: " . $e->getMessage() . "\n";
    exit(1);
}


// --- 2. BENCHMARK PHASE ---

$endTime = time() + $duration;
$operations = 0;

while (time() < $endTime) {
    $redis = new Redis();
    try {
        // Connect for each operation to simulate churn
        if ($redis->connect($host, $port, 0.1)) {
            // Get the big key in the loop
            $result = $redis->get($redisKey);
            if ($result !== false) {
                $operations++;
            }
            // Close the connection immediately
            $redis->close();
        }
    } catch (RedisException $e) {
        // Ignore connection errors and continue
        continue;
    }
}


// --- 3. RESULTS ---

$rps = $operations / $duration;
echo "----------------------------------------\n";
echo "Benchmark Complete.\n";
echo "Total Operations (GET big_key): $operations\n";
echo "Requests per Second (RPS): " . round($rps) . "\n";
echo "----------------------------------------\n";