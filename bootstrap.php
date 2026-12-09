<?php

require __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
// safeLoad() evita fallos en producción si las variables ya vienen del entorno (como en Render)
$dotenv->safeLoad();

use App\Chat;
use App\GeminiService;

$aiService = new GeminiService();

return new Chat($aiService);