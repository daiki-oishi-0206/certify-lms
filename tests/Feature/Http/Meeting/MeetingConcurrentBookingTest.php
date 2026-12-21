<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Meeting;

use App\Enums\MeetingStatus;
use App\Models\Certification;
use App\Models\CoachAvailability;
use App\Models\Enrollment;
use App\Models\Meeting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Str;
use Tests\TestCase;

class MeetingConcurrentBookingTest extends TestCase
{
    use DatabaseMigrations;

    // テスト用HTTPサーバーのプロセスを保持する
    private $serverProcess = null;

    // 作成したCookieファイルを保持し、最後に削除する
    /** @var array<int, string> */
    private array $cookieFiles = [];

    public function test_concurrent_booking_for_same_coach_and_slot_creates_only_one_meeting(): void
    {
        // ① テストに必要なユーザーを作成する
        // 予約を送信する受講生を2人作成する
        $studentA = User::factory()->student()->inProgress()->create([
            'max_meetings' => 3,
        ]);

        $studentB = User::factory()->student()->inProgress()->create([
            'max_meetings' => 3,
        ]);

        // コーチを資格に割り当てるため、管理者を作成する
        $admin = User::factory()->admin()->create();

        // 予約を受け付けるコーチを作成する
        $coach = User::factory()->coach()->inProgress()->create([
            'meeting_url' => 'https://meet.example.com/coach-room',
        ]);

        // 公開済みの資格を作成する
        $certification = Certification::factory()->published()->create();

        // 作成したコーチを資格に割り当てる
        $certification->coaches()->attach($coach->id, [
            'id' => (string) Str::ulid(),
            'assigned_by_user_id' => $admin->id,
            'assigned_at' => now(),
            'unassigned_at' => null,
        ]);

        // 予約する日時を設定する（次の月曜日の10時）
        $scheduledAt = now()
            ->startOfDay()
            ->next(Carbon::MONDAY)
            ->setTime(10, 0);

        // コーチの月曜日の予約可能時間を設定する
        CoachAvailability::factory()
            ->forCoach($coach)
            ->onDay(Carbon::MONDAY)
            ->timeRange('09:00:00', '18:00:00')
            ->create();

        // 受講生Aの受講情報を作成する
        $enrollmentA = Enrollment::factory()
            ->for($studentA, 'user')
            ->for($certification)
            ->learning()
            ->create();

        // 受講生Bの受講情報を作成する
        $enrollmentB = Enrollment::factory()
            ->for($studentB, 'user')
            ->for($certification)
            ->learning()
            ->create();

        // ② テスト用HTTPサーバーの接続先を準備する
        $port = $this->findAvailablePort();
        $baseUrl = "http://127.0.0.1:{$port}";

        try {
            // Laravelを別プロセスで起動する
            $this->startHttpServer($port);

            // HTTPサーバーがリクエストを受け付けられる状態になるまで待つ
            $this->waitForHttpServer($baseUrl);

            // ③ 受講生A・Bをそれぞれログインさせる
            // それぞれ独立したCookieとCSRFトークンを取得する
            $sessionA = $this->login($baseUrl, $studentA, $enrollmentA);
            $sessionB = $this->login($baseUrl, $studentB, $enrollmentB);

            // ④ 2人から同じコーチ・同じ時刻への予約リクエストを送信する
            $responses = $this->sendConcurrentRequests([
                [
                    'url' => $baseUrl . parse_url(
                        route('meetings.store', $enrollmentA),
                        PHP_URL_PATH,
                    ),
                    'cookie' => $sessionA['cookie'],
                    'token' => $sessionA['token'],
                    'referer' => $baseUrl . parse_url(
                        route('meetings.create', $enrollmentA),
                        PHP_URL_PATH,
                    ),
                    'scheduled_at' => $scheduledAt->format('Y-m-d\TH:i:s'),
                ],
                [
                    'url' => $baseUrl . parse_url(
                        route('meetings.store', $enrollmentB),
                        PHP_URL_PATH,
                    ),
                    'cookie' => $sessionB['cookie'],
                    'token' => $sessionB['token'],
                    'referer' => $baseUrl . parse_url(
                        route('meetings.create', $enrollmentB),
                        PHP_URL_PATH,
                    ),
                    'scheduled_at' => $scheduledAt->format('Y-m-d\TH:i:s'),
                ],
            ]);

            // 2件のHTTPレスポンスが返ってきたことを確認する
            $this->assertCount(2, $responses);

            // ⑤ 予約成功時のリダイレクト先を持つレスポンスを抽出する
            $successfulResponses = array_filter(
                $responses,
                fn(array $response): bool => preg_match(
                    '#^/meetings/[^/]+$#',
                    parse_url($response['location'], PHP_URL_PATH) ?? '',
                ) === 1,
            );

            // 2人のうち、予約成功は1人だけであることを確認する
            $this->assertCount(
                1,
                $successfulResponses,
                '一方の予約だけが成功すること。HTTPレスポンス: '
                    . var_export($responses, true),
            );

            // DBに作成された面談が1件だけであることを確認する
            $this->assertDatabaseCount('meetings', 1);

            // 同じコーチ・同じ時刻・予約済みの面談が1件だけであることを確認する
            $this->assertSame(
                1,
                Meeting::query()
                    ->where('coach_id', $coach->id)
                    ->where('scheduled_at', $scheduledAt)
                    ->where('status', MeetingStatus::Reserved->value)
                    ->count(),
                '同一コーチ・同一時刻の予約は1件だけ作成されること',
            );
        } finally {
            // テストの成功・失敗にかかわらず、HTTPサーバーを終了する
            $this->stopHttpServer();

            // 作成したCookieファイルを削除する
            $this->deleteCookieFiles();
        }
    }

    /**
     * OSが使用していないポート番号を取得する
     */
    private function findAvailablePort(): int
    {
        // ポート番号を指定せずにソケットを作成し、空きポートを割り当ててもらう
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);

        if ($socket === false) {
            $this->fail("空きポートを取得できない: {$error}");
        }

        // 割り当てられたポート番号を取得する
        $address = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr(strrchr($address, ':'), 1);
    }

    /**
     * テスト用のLaravel HTTPサーバーを起動する
     */
    private function startHttpServer(int $port): void
    {
        // テスト用サーバーに渡す環境変数を設定する
        $environment = array_merge(getenv(), [
            'APP_ENV' => 'testing',
            'DB_DATABASE' => 'testing',
            'SESSION_DRIVER' => 'file',
            'APP_URL' => "http://127.0.0.1:{$port}",
            'MAIL_MAILER' => 'array',
            'QUEUE_CONNECTION' => 'sync',

            // PHP組み込みサーバーで複数のリクエストを処理できるようにする
            'PHP_CLI_SERVER_WORKERS' => '4',
        ]);

        // PHP組み込みサーバーを別プロセスとして起動する
        $this->serverProcess = proc_open(
            [
                PHP_BINARY,
                '-S',
                "127.0.0.1:{$port}",
                '-t',
                public_path(),
                public_path('index.php'),
            ],
            [
                0 => ['file', '/dev/null', 'r'],
                1 => ['file', '/dev/null', 'w'],
                2 => ['file', '/dev/null', 'w'],
            ],
            $pipes,
            base_path(),
            $environment,
        );

        if (! is_resource($this->serverProcess)) {
            $this->fail('テスト用HTTPサーバーを起動できない');
        }
    }

    /**
     * HTTPサーバーが起動するまで待機する
     */
    private function waitForHttpServer(string $baseUrl): void
    {
        // 最大5秒間、100ミリ秒間隔で接続を試す
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $socket = @fsockopen(
                '127.0.0.1',
                (int) parse_url($baseUrl, PHP_URL_PORT),
            );

            // 接続できたらサーバー起動完了
            if ($socket !== false) {
                fclose($socket);

                return;
            }

            usleep(100_000);
        }

        $this->fail('テスト用HTTPサーバーが起動しなかった');
    }

    /**
     * 受講生をログインさせ、CookieとCSRFトークンを取得する
     *
     * @return array{cookie: string, token: string}
     */
    private function login(
        string $baseUrl,
        User $user,
        Enrollment $enrollment,
    ): array {
        // 受講生ごとに独立したCookieファイルを作成する
        $cookieFile = tempnam(sys_get_temp_dir(), 'meeting-cookie-');

        if ($cookieFile === false) {
            $this->fail('Cookieファイルを作成できない');
        }

        $this->cookieFiles[] = $cookieFile;

        // ログイン画面を取得する
        $handle = curl_init($baseUrl . '/login');

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $cookieFile,
            CURLOPT_COOKIEFILE => $cookieFile,
        ]);

        $loginPage = curl_exec($handle);
        curl_close($handle);

        if (! is_string($loginPage)) {
            $this->fail('ログイン画面を取得できない');
        }

        // ログイン画面のHTMLからCSRFトークンを取得する
        preg_match(
            '/name="_token"\s+value="([^"]+)"/',
            $loginPage,
            $matches,
        );

        $loginToken = $matches[1] ?? '';

        $this->assertNotEmpty(
            $loginToken,
            'ログイン画面からCSRFトークンを取得できること',
        );

        // 取得したトークンとユーザー情報でログインする
        $handle = curl_init($baseUrl . '/login');

        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => [
                '_token' => $loginToken,
                'email' => $user->email,
                'password' => 'password',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $cookieFile,
            CURLOPT_COOKIEFILE => $cookieFile,
            CURLOPT_FOLLOWLOCATION => false,
        ]);

        curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        // ログイン後にリダイレクトされることを確認する
        $this->assertContains(
            $status,
            [302, 303],
            '受講生のログインが成功すること',
        );

        // ログイン後の予約画面にアクセスする
        $createUrl = $baseUrl . parse_url(
            route('meetings.create', $enrollment),
            PHP_URL_PATH,
        );

        $handle = curl_init($createUrl);

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $cookieFile,
            CURLOPT_COOKIEFILE => $cookieFile,
        ]);

        $createPage = curl_exec($handle);
        $createStatus = curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        // ログイン済みの状態で予約画面を表示できることを確認する
        $this->assertSame(
            200,
            $createStatus,
            'ログイン後に予約画面を表示できること',
        );

        if (! is_string($createPage)) {
            $this->fail('予約画面を取得できない');
        }

        // 予約画面に含まれるCSRFトークンを取得する
        preg_match(
            '/name="_token"\s+value="([^"]+)"/',
            $createPage,
            $matches,
        );

        $token = $matches[1] ?? '';

        $this->assertNotEmpty(
            $token,
            '予約画面からCSRFトークンを取得できること',
        );

        // CookieとCSRFトークンを呼び出し元に返す
        return [
            'cookie' => $cookieFile,
            'token' => $token,
        ];
    }

    /**
     * 複数のHTTPリクエストを並行して送信する
     *
     * @param array<int, array{
     *     url: string,
     *     cookie: string,
     *     token: string,
     *     referer: string,
     *     scheduled_at: string
     * }> $requests
     * @return array<int, array{status: int, location: string}>
     */
    private function sendConcurrentRequests(array $requests): array
    {
        // 複数リクエストをまとめて管理するハンドルを作成する
        $multiHandle = curl_multi_init();

        $handles = [];
        $responses = [];
        $responseHeaders = [];

        // 送信するリクエストごとに設定する
        foreach ($requests as $index => $request) {
            $responseHeaders[$index] = [];

            $handle = curl_init($request['url']);

            curl_setopt_array($handle, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => [
                    '_token' => $request['token'],
                    'scheduled_at' => $request['scheduled_at'],
                    'topic' => '並行予約テスト',
                ],
                CURLOPT_RETURNTRANSFER => true,

                // 受講生ごとのログインCookieを使用する
                CURLOPT_COOKIEFILE => $request['cookie'],
                CURLOPT_COOKIEJAR => $request['cookie'],

                // 予約画面から送信されたリクエストとして扱う
                CURLOPT_REFERER => $request['referer'],

                // リダイレクト先へ自動移動せず、レスポンスを取得する
                CURLOPT_FOLLOWLOCATION => false,

                // レスポンスヘッダーからリダイレクト先を取得する
                CURLOPT_HEADERFUNCTION => function (
                    $handle,
                    string $header,
                ) use (&$responseHeaders, $index): int {
                    $length = strlen($header);

                    if (stripos($header, 'Location:') === 0) {
                        $responseHeaders[$index]['location'] = trim(
                            substr($header, 9),
                        );
                    }

                    return $length;
                },
            ]);

            // リクエストを並行処理用のハンドルに追加する
            curl_multi_add_handle($multiHandle, $handle);

            $handles[$index] = $handle;
        }

        // 登録したすべてのHTTPリクエストを実行する
        do {
            $status = curl_multi_exec($multiHandle, $active);

            // 処理中のリクエストがある間は完了を待つ
            if ($active > 0) {
                curl_multi_select($multiHandle, 1.0);
            }
        } while ($active > 0 && $status === CURLM_OK);

        // 各リクエストのレスポンスを取得する
        foreach ($handles as $index => $handle) {
            $responses[$index] = [
                'status' => curl_getinfo($handle, CURLINFO_HTTP_CODE),
                'location' => $responseHeaders[$index]['location'] ?? '',
            ];

            // 使用済みのハンドルを解放する
            curl_multi_remove_handle($multiHandle, $handle);
            curl_close($handle);
        }

        // 並行処理用のハンドルを解放する
        curl_multi_close($multiHandle);

        return $responses;
    }

    /**
     * テスト用HTTPサーバーを終了する
     */
    private function stopHttpServer(): void
    {
        if (is_resource($this->serverProcess)) {
            // サーバープロセスを終了する
            proc_terminate($this->serverProcess);
            proc_close($this->serverProcess);
            $this->serverProcess = null;
        }
    }

    /**
     * 作成したCookieファイルを削除する
     */
    private function deleteCookieFiles(): void
    {
        foreach ($this->cookieFiles as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }

        // 管理していたCookieファイルの一覧を空にする
        $this->cookieFiles = [];
    }
}
