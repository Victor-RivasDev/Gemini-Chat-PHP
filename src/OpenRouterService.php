<?php

namespace App;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;

class OpenRouterService implements AiServiceInterface
{
    protected Client $client;
    protected string $model;

    public function __construct()
    {
        $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $this->model = $_ENV['OPENROUTER_MODEL'] ?? 'google/gemini-2.0-flash-001';

        $this->client = new Client([
            'base_uri' => 'https://openrouter.ai/api/v1/',
            'timeout' => 30,
            'headers' => [
                'Authorization' => 'Bearer ' . ($_ENV['OPENROUTER_API_KEY'] ?? ''),
                'Content-Type' => 'application/json',
            ],
            'curl' => [
                CURLOPT_VERBOSE => false,
                CURLOPT_STDERR => fopen($nullDevice, 'w'),
            ],
        ]);
    }

    public function getResponse(string $question): string
    {
        try {
            $result = $this->client->post('chat/completions', [
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Eres un agente de ayuda. Explica conceptos de manera clara y didáctica, respuestas cortas pero muy precisas explicando de forma basica y facil para que todos aprendan, siempre en español, sin tantos signos pero capaz de dejar lineas cuando sea necesario.'
                        ],
                        [
                            'role' => 'user',
                            'content' => $question
                        ],
                    ],
                    'max_tokens' => 1000,
                ],
            ]);

            $body = json_decode((string) $result->getBody(), true);
            return $body['choices'][0]['message']['content'] ?? 'No se recibió respuesta del modelo.';

        } catch (ClientException $e) {
            $errorBody = $e->hasResponse() ? (string) $e->getResponse()->getBody() : $e->getMessage();
            error_log('OpenRouter ClientException: ' . $errorBody);
            return 'El modelo de IA no está disponible en este momento. Intenta más tarde.';

        } catch (GuzzleException $e) {
            error_log('OpenRouter GuzzleException: ' . $e->getMessage());
            return 'Error de conexión con el servicio de IA.';
        }
    }
}
