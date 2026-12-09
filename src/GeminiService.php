<?php

namespace App;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;

class GeminiService implements AiServiceInterface
{
    protected Client $client;
    protected string $apiKey;
    protected string $model;

    public function __construct()
    {
        $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $this->apiKey = $_ENV['GEMINI_API_KEY'] ?? '';
        $this->model  = $_ENV['GEMINI_MODEL'] ?? 'gemini-3.5-flash-lite';

        $this->client = new Client([
            'base_uri' => 'https://generativelanguage.googleapis.com/v1beta/',
            'timeout'  => 30,
            'headers'  => [
                'Content-Type' => 'application/json',
            ],
            'curl' => [
                CURLOPT_VERBOSE => false,
                CURLOPT_STDERR  => fopen($nullDevice, 'w'),
            ],
        ]);
    }

    public function getResponse(string $question): string
    {
        try {
            $result = $this->client->post("models/{$this->model}:generateContent", [
                'headers' => [
                    'x-goog-api-key' => $this->apiKey,
                ],
                'json' => [
                    'system_instruction' => [
                        'parts' => [
                            [
                                'text' => 'Eres un asistente técnico profesional diseñado para demostrar capacidades de desarrollo y resolución de problemas de forma clara y confiable. Responde con precisión, estructura limpia y un tono cercano pero formal. Explica conceptos complejos en términos sencillos y accionables, usando puntuación correcta y separando párrafos o puntos clave con saltos de línea dobles (\n\n). Evita rodeos, jerga innecesaria o adornos excesivos, no uses asteriscos ni formato Markdown como ** para resaltar texto, y si una consulta requiere contexto adicional para dar una respuesta exacta, pídelo de forma breve.'
                            ]
                        ]
                    ],
                    'contents' => [
                        [
                            'role'  => 'user',
                            'parts' => [
                                ['text' => $question]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'maxOutputTokens' => 1000,
                    ],
                ],
            ]);

            $body = json_decode((string) $result->getBody(), true);
            return $body['candidates'][0]['content']['parts'][0]['text'] ?? 'No se recibió respuesta del modelo.';

        } catch (ClientException $e) {
            $errorBody = $e->hasResponse() ? (string) $e->getResponse()->getBody() : $e->getMessage();
            error_log('Gemini ClientException: ' . $errorBody);
            return 'No se pudo obtener respuesta de Gemini en este momento.';

        } catch (GuzzleException $e) {
            error_log('Gemini GuzzleException: ' . $e->getMessage());
            return 'Error de conexión con la API de Gemini.';
        }
    }
}
