<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Http\Services\ApiService;

use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function store(Request $request, $threadId)
    {
        // Handle audio file upload and processing
        if ($request->hasFile('audio')) {
            $audioFile = $request->file('audio');
            $timestamp = now()->format('YmdHis');
            $fileExtension = $audioFile->getClientOriginalExtension() ?: 'webm';
            $storagePath = $audioFile->storeAs('audio', "audio_{$timestamp}.{$fileExtension}", 'public');

            // Create initial message record
            $message = Message::create([
                'thread_id' => $threadId,
                'message_en' => 'Processing...', // Placeholder
                'message_ja' => '処理中...', // Placeholder
                'sender' => 1, // 1 = user
                'audio_file_path' => $storagePath
            ]);

            // Send audio to transcription API
            $apiService = new ApiService();
            $transcriptionResult = $apiService->transcribeAudio($path);
            $transcribedText = $transcriptionResult['text'];
            $message->update([
                'message_en' => $transcribedText,
                'message_ja' => 'Translation pending', // Can be translated using translation API
            ]);

            // Get conversation history and generate AI response
            $conversationHistory = Message::where('thread_id', $threadId)->get();
            $aiResponse = $apiService->generateConversationResponse($conversationHistory);
            $aiResponseText = $aiResponse['choices'][0]['message']['content'] ?? 'No response from AI';
            
            // Create AI message record
            $aiMessage = Message::create([
                'thread_id' => $threadId,
                'message_en' => $aiResponseText,
                'message_ja' => 'AI response', // Placeholder
                'sender' => 2, // 2 = AI assistant
                'audio_file_path' => null
            ]);

            // Generate speech audio for AI response
            $speechFilePath = $apiService->generateSpeechAudio($aiResponseText);
            // Save audio file path to database
            $aiMessage->update([
                'audio_file_path' => $speechFilePath
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Message saved successfully',
                'data' => $message
            ], 201);
        }
        return response()->json([
            'status' => 'error',
            'message' => 'No audio file provided'
        ], 400);
    }

    /**
     * Translate English message to Japanese
     */
    public function translate(Request $request, int $threadId, int $messageId)
    {
        $message = Message::where('thread_id', $threadId)->where('id', $messageId)->firstOrFail();
        $apiService = new ApiService();
        $japaneseTranslation = $apiService->translateToJapanese($message->message_en);
        $message->update(['message_ja' => $japaneseTranslation]);
        return response()->json([
            'status' => 'success',
            'message_ja' => $japaneseTranslation,
        ]);
    }

    /**
     * スレッド内の全メッセージを返す
     */
    public function list($threadId)
    {
        $messages = Message::where('thread_id', $threadId)->orderBy('id')->get();
        return response()->json([
            'messages' => $messages
        ]);
    }
}
