# Envoy as a Redis Proxy: Performance Benchmark

This repository contains a proof-of-concept (POC) project to demonstrate the performance advantages of using Envoy as a proxy for Redis, especially in high-connection-churn scenarios.

## The Problem

When an application frequently opens and closes connections to a Redis server, the overhead of establishing new connections can become a significant bottleneck. This is particularly true for applications that are not designed to use persistent connections or connection pooling.

## The Solution: Envoy Proxy

Envoy can be used as a proxy to Redis, maintaining a pool of connections to the Redis server. The application connects to Envoy, which then forwards the requests to Redis over its persistent connections. This significantly reduces the connection overhead and can lead to a dramatic improvement in performance.

## Project Components

*   **`docker-compose.yml`**: Defines the services for the benchmark environment:
    *   `redis`: A standard Redis container.
    *   `envoy`: The Envoy proxy, configured to connect to the Redis service.
    *   `php-app`: A PHP container with the Redis extension, used to run the benchmark script.
*   **`envoy.yaml`**: The configuration for the Envoy proxy. It listens on port `1999` and forwards traffic to the `redis` service.
*   **`benchmark.php`**: A PHP script that benchmarks Redis performance by repeatedly connecting, sending a `GET` command, and disconnecting.
*   **`Dockerfile`**: The Dockerfile for the `php-app` service.

## Getting Started

### Prerequisites

*   Docker
*   Docker Compose

### Setup

1.  **Clone the repository:**
    ```bash
    git clone https://github.com/matrachma/php-envoy-redis.git
    cd php-envoy-redis
    ```

2.  **Build and start the services:**
    ```bash
    docker-compose up -d --build
    ```

## Running the Benchmarks

The `benchmark.php` script takes three arguments: `<host>`, `<port>`, and `<duration_seconds>`.

### 1. Benchmark: Direct Connection to Redis

This benchmark connects the PHP script directly to the Redis container.

```bash
docker-compose exec php-app php benchmark.php redis 6379 10
```

You will see output similar to this:

```
Connecting to redis:6379 to set 'big_key'...
Successfully set key. Starting benchmark...
----------------------------------------
Benchmark Complete.
Total Operations (GET big_key): <some_number>
Requests per Second (RPS): <some_rps>
----------------------------------------
```

### 2. Benchmark: Connection via Envoy Proxy

This benchmark connects the PHP script to the Envoy proxy, which then forwards the requests to Redis.

```bash
docker-compose exec php-app php benchmark.php envoy 1999 10
```

You will see output similar to this:

```
Connecting to envoy:1999 to set 'big_key'...
Successfully set key. Starting benchmark...
----------------------------------------
Benchmark Complete.
Total Operations (GET big_key): <a_much_larger_number>
Requests per Second (RPS): <a_much_higher_rps>
----------------------------------------
```

### 3. Benchmark: Simulating a Remote Redis Server

To better simulate a real-world scenario, you can benchmark against a remote Redis server. The Envoy configuration is already set up to proxy to a remote Redis instance on port `1991`.

**Configuration:**

1.  Open the `docker-compose.yml` file.
2.  Locate the `extra_hosts` section for both the `envoy` and `php-app` services.
3.  Change the IP address `10.10.10.10` to the actual IP address of your remote Redis server.

    ```yaml
    extra_hosts:
      - "remote_redis:YOUR_REMOTE_REDIS_IP"
    ```

**Running the Remote Benchmarks:**

*   **Direct to Remote Redis:**

    ```bash
    docker-compose exec php-app php benchmark.php remote_redis 6379 10
    ```

*   **Via Envoy to Remote Redis:**

    ```bash
    docker-compose exec php-app php benchmark.php envoy 1991 10
    ```

## Expected Results

The benchmark connecting through Envoy should show a significantly higher number of "Requests per Second" (RPS), especially in the remote Redis scenario. This is because Envoy is handling the connection management, and the PHP script doesn't have to pay the cost of establishing a new connection for each request. The latency of the network connection to the remote Redis server will make the performance difference even more dramatic.

This demonstrates the value of using Envoy as a Redis proxy in environments with high connection churn.
