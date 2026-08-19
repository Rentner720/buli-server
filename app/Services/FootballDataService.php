<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FootballDataService
{
    private string $baseUrl;

    private string $token;

    public function __construct()
    {
        $this->baseUrl = config('services.football_data.base_url');
        $this->token = config('services.football_data.token');
    }

    private function request(string $endpoint, array $query = []): array
    {
        $response = Http::withHeaders([
            'X-Auth-Token' => $this->token,
        ])
            ->acceptJson()
            ->get($this->baseUrl . $endpoint, $query);

        Log::info('Football Data API request', [
            'endpoint' => $endpoint,
            'query' => $query,
            'status' => $response->status(),
            'rate_limit' => $response->header('X-Requests-Available-Minute'),
        ]);

        return $response
            ->throw()
            ->json();
    }

    public function matches(array $query = []): array
    {
        return $this->request('/competitions/BL1/matches', $query);
    }

    public function standings(): array
    {
        return $this->request('/competitions/BL1/standings');
    }
}