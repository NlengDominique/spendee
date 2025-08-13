<?php

/**
 * Performance Testing Script for Task Management API
 * 
 * This script tests various performance aspects of the API including:
 * - Response times with and without caching
 * - Database query optimization
 * - Load testing simulation
 * - Memory usage monitoring
 */

require_once 'vendor/autoload.php';

class PerformanceTester
{
    private string $baseUrl;
    private ?string $authToken = null;
    private array $results = [];

    public function __construct(string $baseUrl = 'http://localhost:8000/api')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Run all performance tests
     */
    public function runAllTests(): void
    {
        echo "🚀 Starting Performance Tests for Task Management API\n";
        echo "=" . str_repeat("=", 60) . "\n\n";

        $this->authenticate();
        $this->testResponseTimes();
        $this->testCachingPerformance();
        $this->testDatabaseOptimization();
        $this->testLoadHandling();
        $this->testMemoryUsage();
        $this->generateReport();
    }

    /**
     * Authenticate and get token
     */
    private function authenticate(): void
    {
        echo "🔐 Authenticating...\n";
        
        $response = $this->makeRequest('POST', '/login', [
            'email' => 'test@example.com',
            'password' => 'password'
        ]);

        if (isset($response['token'])) {
            $this->authToken = $response['token'];
            echo "✅ Authentication successful\n\n";
        } else {
            echo "❌ Authentication failed. Make sure test user exists.\n";
            echo "Run: php artisan db:seed --class=TaskSeeder\n\n";
            exit(1);
        }
    }

    /**
     * Test basic response times
     */
    private function testResponseTimes(): void
    {
        echo "⏱️  Testing Response Times...\n";

        $endpoints = [
            'GET /tasks' => '/tasks',
            'GET /tasks/stats' => '/tasks/stats',
            'GET /tasks/completed/list' => '/tasks/completed/list',
            'GET /performance/metrics' => '/performance/metrics',
        ];

        foreach ($endpoints as $name => $endpoint) {
            $times = [];
            
            // Run each test 5 times
            for ($i = 0; $i < 5; $i++) {
                $start = microtime(true);
                $this->makeRequest('GET', $endpoint);
                $times[] = (microtime(true) - $start) * 1000;
            }

            $avgTime = array_sum($times) / count($times);
            $this->results['response_times'][$name] = [
                'average' => round($avgTime, 2),
                'min' => round(min($times), 2),
                'max' => round(max($times), 2),
            ];

            echo sprintf("  %s: %.2fms (avg)\n", $name, $avgTime);
        }
        echo "\n";
    }

    /**
     * Test caching performance
     */
    private function testCachingPerformance(): void
    {
        echo "🗄️  Testing Caching Performance...\n";

        // Clear cache first
        $this->makeRequest('POST', '/performance/clear-cache');
        
        // Test without cache (first request)
        $start = microtime(true);
        $this->makeRequest('GET', '/tasks');
        $timeWithoutCache = (microtime(true) - $start) * 1000;

        // Test with cache (second request)
        $start = microtime(true);
        $this->makeRequest('GET', '/tasks');
        $timeWithCache = (microtime(true) - $start) * 1000;

        $improvement = (($timeWithoutCache - $timeWithCache) / $timeWithoutCache) * 100;

        $this->results['caching'] = [
            'without_cache' => round($timeWithoutCache, 2),
            'with_cache' => round($timeWithCache, 2),
            'improvement' => round($improvement, 2),
        ];

        echo sprintf("  Without cache: %.2fms\n", $timeWithoutCache);
        echo sprintf("  With cache: %.2fms\n", $timeWithCache);
        echo sprintf("  Improvement: %.2f%%\n\n", $improvement);
    }

    /**
     * Test database optimization with different query patterns
     */
    private function testDatabaseOptimization(): void
    {
        echo "🗃️  Testing Database Optimization...\n";

        $queries = [
            'All tasks' => '/tasks',
            'Filtered by status' => '/tasks?status=pending',
            'Filtered by priority' => '/tasks?priority=high',
            'Complex filter' => '/tasks?status=pending&priority=high&sort_by=due_date',
            'Completed tasks' => '/tasks/completed/list',
        ];

        foreach ($queries as $name => $endpoint) {
            $start = microtime(true);
            $response = $this->makeRequest('GET', $endpoint);
            $time = (microtime(true) - $start) * 1000;

            $this->results['database_queries'][$name] = round($time, 2);
            echo sprintf("  %s: %.2fms\n", $name, $time);
        }
        echo "\n";
    }

    /**
     * Simulate load testing
     */
    private function testLoadHandling(): void
    {
        echo "🔄 Testing Load Handling (Concurrent Requests)...\n";

        $concurrentRequests = 10;
        $processes = [];
        $startTime = microtime(true);

        // Simulate concurrent requests using curl
        for ($i = 0; $i < $concurrentRequests; $i++) {
            $cmd = sprintf(
                'curl -s -w "%%{time_total}" -H "Authorization: Bearer %s" "%s/tasks" > /dev/null',
                $this->authToken,
                $this->baseUrl
            );
            
            $processes[] = popen($cmd, 'r');
        }

        // Wait for all processes to complete
        $times = [];
        foreach ($processes as $process) {
            $time = floatval(fread($process, 1024)) * 1000;
            $times[] = $time;
            pclose($process);
        }

        $totalTime = (microtime(true) - $startTime) * 1000;
        $avgTime = array_sum($times) / count($times);

        $this->results['load_testing'] = [
            'concurrent_requests' => $concurrentRequests,
            'total_time' => round($totalTime, 2),
            'average_response_time' => round($avgTime, 2),
            'requests_per_second' => round($concurrentRequests / ($totalTime / 1000), 2),
        ];

        echo sprintf("  Concurrent requests: %d\n", $concurrentRequests);
        echo sprintf("  Total time: %.2fms\n", $totalTime);
        echo sprintf("  Average response time: %.2fms\n", $avgTime);
        echo sprintf("  Requests per second: %.2f\n\n", $concurrentRequests / ($totalTime / 1000));
    }

    /**
     * Test memory usage
     */
    private function testMemoryUsage(): void
    {
        echo "💾 Testing Memory Usage...\n";

        $response = $this->makeRequest('GET', '/performance/metrics');
        
        if (isset($response['memory'])) {
            $this->results['memory'] = $response['memory'];
            echo sprintf("  Current usage: %s\n", $response['memory']['current_usage']);
            echo sprintf("  Peak usage: %s\n", $response['memory']['peak_usage']);
            echo sprintf("  Memory limit: %s\n", $response['memory']['limit']);
        }
        echo "\n";
    }

    /**
     * Generate performance report
     */
    private function generateReport(): void
    {
        echo "📊 Performance Test Results\n";
        echo "=" . str_repeat("=", 60) . "\n\n";

        // Response Times Summary
        echo "Response Times:\n";
        foreach ($this->results['response_times'] as $endpoint => $times) {
            echo sprintf("  %s: %sms (avg)\n", $endpoint, $times['average']);
        }
        echo "\n";

        // Caching Performance
        if (isset($this->results['caching'])) {
            echo "Caching Performance:\n";
            echo sprintf("  Cache improvement: %s%%\n", $this->results['caching']['improvement']);
            echo "\n";
        }

        // Load Testing Results
        if (isset($this->results['load_testing'])) {
            echo "Load Testing:\n";
            echo sprintf("  Requests per second: %s\n", $this->results['load_testing']['requests_per_second']);
            echo "\n";
        }

        // Performance Recommendations
        $this->generateRecommendations();

        // Save results to file
        file_put_contents('performance_results.json', json_encode($this->results, JSON_PRETTY_PRINT));
        echo "📁 Detailed results saved to performance_results.json\n\n";
    }

    /**
     * Generate performance recommendations
     */
    private function generateRecommendations(): void
    {
        echo "💡 Performance Recommendations:\n";

        $avgResponseTime = array_sum(array_column($this->results['response_times'], 'average')) / 
                          count($this->results['response_times']);

        if ($avgResponseTime > 500) {
            echo "  ⚠️  Average response time is high (>500ms). Consider:\n";
            echo "     - Enabling Redis caching\n";
            echo "     - Adding more database indexes\n";
            echo "     - Optimizing queries\n";
        } elseif ($avgResponseTime > 200) {
            echo "  ⚡ Response times are moderate. Consider:\n";
            echo "     - Fine-tuning cache TTL values\n";
            echo "     - Implementing query result caching\n";
        } else {
            echo "  ✅ Response times are excellent (<200ms)\n";
        }

        if (isset($this->results['caching']['improvement']) && $this->results['caching']['improvement'] < 20) {
            echo "  ⚠️  Cache improvement is low. Consider:\n";
            echo "     - Increasing cache TTL for stable data\n";
            echo "     - Implementing more aggressive caching strategies\n";
        }

        if (isset($this->results['load_testing']['requests_per_second']) && 
            $this->results['load_testing']['requests_per_second'] < 50) {
            echo "  ⚠️  Low throughput detected. Consider:\n";
            echo "     - Implementing connection pooling\n";
            echo "     - Adding load balancing\n";
            echo "     - Scaling horizontally\n";
        }

        echo "\n";
    }

    /**
     * Make HTTP request
     */
    private function makeRequest(string $method, string $endpoint, array $data = []): array
    {
        $url = $this->baseUrl . $endpoint;
        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => array_filter([
                'Content-Type: application/json',
                'Accept: application/json',
                $this->authToken ? 'Authorization: Bearer ' . $this->authToken : null,
            ]),
            CURLOPT_POSTFIELDS => $data ? json_encode($data) : null,
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 400) {
            echo "❌ Request failed: $method $endpoint (HTTP $httpCode)\n";
            return [];
        }

        return json_decode($response, true) ?? [];
    }
}

// Run the performance tests
if (php_sapi_name() === 'cli') {
    $tester = new PerformanceTester();
    $tester->runAllTests();
} else {
    echo "This script should be run from the command line.\n";
    echo "Usage: php performance_test.php\n";
}