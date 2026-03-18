<?php

namespace App\Workflow\Nodes\Actions;

use App\Workflow\Nodes\NodeDefinition;
use Illuminate\Support\Facades\Http;

class HttpRequestAction extends NodeDefinition
{
    public function name(): string { return 'HTTP Request'; }
    public function type(): string { return 'action'; }
    public function description(): string { return 'Send an HTTP request to an external API.'; }
    public function icon(): string { return 'globe'; }
    public function color(): string { return '#3b82f6'; }

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'url' => ['type' => 'string', 'format' => 'uri'],
                'method' => ['type' => 'string', 'enum' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], 'default' => 'GET'],
                'headers' => ['type' => 'object', 'additionalProperties' => ['type' => 'string']],
                'body' => ['type' => 'object'],
                'timeout' => ['type' => 'integer', 'default' => 30],
            ],
            'required' => ['url', 'method'],
        ];
    }

    public function execute(array $config, array $input): array
    {
        $method = strtolower($config['method'] ?? 'get');
        $url = $this->interpolate($config['url'], $input);
        $headers = $config['headers'] ?? [];
        $body = $config['body'] ?? null;
        $timeout = $config['timeout'] ?? 30;

        $response = Http::withHeaders($headers)
            ->timeout($timeout)
            ->$method($url, $body);

        return [
            'status_code' => $response->status(),
            'headers' => $response->headers(),
            'body' => $response->json() ?? $response->body(),
        ];
    }

    private function interpolate(string $template, array $data): string
    {
        return preg_replace_callback('/\{\{(\w+(?:\.\w+)*)\}\}/', function ($matches) use ($data) {
            return data_get($data, $matches[1], $matches[0]);
        }, $template);
    }
}
