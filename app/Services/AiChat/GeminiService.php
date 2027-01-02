<?php

declare(strict_types=1);

namespace App\Services\AiChat;

use App\Models\Enrollment;
use App\Models\Section;
use App\Enums\AiChatMessageRole;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use JsonException;
use RuntimeException;

class GeminiService
{
    private Client $client;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client([
            'timeout' => 30,
        ]);
    }

    /**
     * 質問と会話履歴をGeminiに渡して回答を取得する。
     */
    public function generateAnswer(
        string $question,
        array $history = [],
        ?Section $section = null,
        ?Enrollment $enrollment = null,
    ): array {
        $contents = [];

        // 直近の会話履歴をGemini用の形式に変換
        foreach ($history as $message) {
            $role = $message['role'] ?? 'user';

            if ($role instanceof AiChatMessageRole) {
                $role = $role->value;
            }

            $contents[] = [
                'role' => $role === 'assistant' ? 'model' : 'user',
                'parts' => [
                    ['text' => $message['content']],
                ],
            ];
        }

        // 今回の質問を追加
        $contents[] = [
            'role' => 'user',
            'parts' => [
                ['text' => $question],
            ],
        ];

        return $this->generateContent(
            $this->buildSystemInstruction($section, $enrollment),
            $contents,
        );
    }

    /**
     * 会話内容からタイトルを生成する。
     */
    public function generateTitle(string $conversationText): string
    {
        $result = $this->generateContent(
            'あなたは会話タイトルを作成するアシスタントです。'
                . '会話内容を要約し、日本語で30文字以内のタイトルを1つだけ返してください。'
                . '説明や引用符は不要です。',
            [
                [
                    'role' => 'user',
                    'parts' => [
                        ['text' => $conversationText],
                    ],
                ],
            ],
        );

        return trim($result['text'], " \t\n\r\0\x0B\"'「」『』");
    }

    /**
     * Section・受講資格情報をプロンプトに付与する。
     */
    private function buildSystemInstruction(
        ?Section $section,
        ?Enrollment $enrollment,
    ): string {
        $instruction = 'あなたは資格学習を支援するAIアシスタントです。'
            . '受講生の質問に対して、分かりやすく正確に回答してください。';

        $context = [];

        if ($section !== null) {
            $context[] = "【閲覧中の教材】\n"
                . "教材名：{$section->title}\n"
                . "説明：{$section->description}\n"
                . "本文：{$section->body}";
        }

        if ($enrollment !== null) {
            $certification = $enrollment->certification;

            if ($certification !== null) {
                $context[] = "【受講中の資格】\n"
                    . "資格名：{$certification->name}\n"
                    . "説明：{$certification->description}";
            }
        }

        if ($context !== []) {
            $instruction .= "\n\n以下の情報を参考に回答してください。\n"
                . implode("\n\n", $context);
        }

        return $instruction;
    }

    /**
     * Gemini APIとの共通通信処理。
     */
    private function generateContent(
        string $systemInstruction,
        array $contents,
    ): array {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');

        if (empty($apiKey)) {
            throw new RuntimeException('Gemini APIキーが設定されていません。');
        }

        if (empty($model)) {
            throw new RuntimeException('Geminiのモデル名が設定されていません。');
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $startTime = hrtime(true);

        try {
            $response = $this->client->post($url, [
                'headers' => [
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $systemInstruction],
                        ],
                    ],
                    'contents' => $contents,
                ],
            ]);

            $data = json_decode(
                $response->getBody()->getContents(),
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } catch (GuzzleException $e) {
            throw new RuntimeException(
                'Gemini APIとの通信に失敗しました。',
                previous: $e,
            );
        } catch (JsonException $e) {
            throw new RuntimeException(
                'Gemini APIのレスポンスを解析できませんでした。',
                previous: $e,
            );
        }

        $text = collect(
            $data['candidates'][0]['content']['parts'] ?? [],
        )
            ->pluck('text')
            ->filter(fn($value) => is_string($value))
            ->implode("\n");

        if ($text === '') {
            throw new RuntimeException('Gemini APIから有効な回答を取得できませんでした。');
        }

        $usage = $data['usageMetadata'] ?? [];

        return [
            'text' => $text,
            'model_name' => $model,
            'prompt_tokens' => $usage['promptTokenCount'] ?? null,
            'completion_tokens' => $usage['candidatesTokenCount'] ?? null,
            'response_time_ms' => (int) ((hrtime(true) - $startTime) / 1_000_000),
        ];
    }
}
