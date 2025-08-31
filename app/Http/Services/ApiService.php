<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\Http;

class ApiService
{
    protected $baseUrl;

    public function __construct()
    {
        $this->baseUrl = 'https://api.openai.com';
    }

    public function transcribeAudio($audioFilePath)
    {
        // Audio file path format: audio/audio_20250626095239.webm
        $fullPath = storage_path('app/public/' . $audioFilePath);
        if (!file_exists($fullPath)) {
            throw new \Exception('Audio file not found: ' . $fullPath);
        }

        $apiResponse = Http::attach(
            'file',
            file_get_contents($fullPath),
            basename($audioFilePath)
        )->withHeaders([
            'Authorization' => 'Bearer ' . env('OPENAI_API_KEY'),
        ])->post($this->baseUrl . '/v1/audio/transcriptions', [
            'model' => 'whisper-1',
            'language' => 'en',
        ]);

        if ($apiResponse->failed()) {
            throw new \Exception('Whisper API request failed: ' . $apiResponse->body());
        }

        return $apiResponse->json();
    }

    /**
     * Generate AI conversation response
     * @param Collection<Message> $conversationMessages
     */
    public function generateConversationResponse($conversationMessages)
    {
        // Convert to OpenAI API message format
        $apiMessages = [];
        // System prompt for English conversation
        $apiMessages[] = [
            'role' => 'system',
            'content' => 'You are a friendly English conversation partner. Respond in clear, natural English suitable for language learning.'
        ];
        foreach ($conversationMessages as $msg) {
            // Map sender: user=1, assistant=2
            $role = $msg->sender === 'user' ? 'user' : 'assistant';
            // Skip empty messages
            if (empty($msg->message_en)) continue;
            $apiMessages[] = [
                'role' => $role,
                'content' => $msg->message_en
            ];
        }
        $apiResponse = Http::withHeaders([
            'Authorization' => 'Bearer ' . env('OPENAI_API_KEY'),
            'Content-Type' => 'application/json',
        ])->post($this->baseUrl . '/v1/chat/completions', [
            'model' => 'gpt-4o-mini',
            'messages' => $apiMessages,
        ]);
        if ($apiResponse->failed()) {
            throw new \Exception('GPT API request failed: ' . $apiResponse->body());
        }

        return $apiResponse->json();
    }

    /**
     * Convert text to speech using TTS API
     * @param string $textToSpeak
     */
    public function generateSpeechAudio($textToSpeak)
    {
        $timestamp = now()->format('YmdHis');
        $fileName = "speech_{$timestamp}.mp3";
        $savePath = storage_path('app/public/ai_audio/' . $fileName);

        $apiKey = env('OPENAI_API_KEY');
        $endpoint = $this->baseUrl . '/v1/audio/speech';
        $requestPayload = [
            'model' => 'tts-1',
            'input' => $textToSpeak,
            'voice' => 'alloy',
            'response_format' => 'mp3',
        ];

        $curlHandle = curl_init($endpoint);
        curl_setopt($curlHandle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curlHandle, CURLOPT_POST, true);
        curl_setopt($curlHandle, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ]);
        curl_setopt($curlHandle, CURLOPT_POSTFIELDS, json_encode($requestPayload));
        $audioContent = curl_exec($curlHandle);
        $statusCode = curl_getinfo($curlHandle, CURLINFO_HTTP_CODE);
        if ($audioContent === false || $statusCode !== 200) {
            $errorMsg = curl_error($curlHandle);
            curl_close($curlHandle);
            throw new \Exception('TTS API request failed: ' . $errorMsg . ' (HTTP ' . $statusCode . ')');
        }
        curl_close($curlHandle);

        // Create directory if it doesn't exist
        $directory = dirname($savePath);
        if (!file_exists($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($savePath, $audioContent);

        // Return path like: ai_audio/speech_yyyymmddhhmmss.mp3
        return 'ai_audio/' . $fileName;
    }

    /**
     * Translate English text to Japanese
     * @param string $englishText
     */
    public function translateToJapanese($englishText)
    {
        $apiKey = env('OPENAI_API_KEY');
        $endpoint = $this->baseUrl . '/v1/chat/completions';
        $requestData = [
            'model' => 'gpt-4o-mini',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Translate the following English text into natural Japanese. Output only the translation without any additional text.'
                ],
                [
                    'role' => 'user',
                    'content' => $englishText
                ]
            ],
        ];
        $apiResponse = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->post($endpoint, $requestData);
        if ($apiResponse->failed()) {
            throw new \Exception('Translation API request failed: ' . $apiResponse->body());
        }
        $responseData = $apiResponse->json();
        return $responseData['choices'][0]['message']['content'] ?? '';
    }
}
