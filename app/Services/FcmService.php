<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    public function credentialsPath(): string
    {
        return (string) (env('FIREBASE_CREDENTIALS') ?: storage_path('app/firebase-credentials.json'));
    }

    public function isConfigured(): bool
    {
        $path = $this->credentialsPath();
        if (! is_file($path)) {
            return false;
        }

        $json = json_decode((string) file_get_contents($path), true);

        return is_array($json)
            && ! empty($json['project_id'])
            && ! empty($json['client_email'])
            && ! empty($json['private_key']);
    }

    public function sendToUser(?User $user, string $title, string $body, array $data = []): bool
    {
        if (! $user || empty($user->fcm_token)) {
            return false;
        }

        return $this->sendToToken($user->fcm_token, $title, $body, $data);
    }

    public function sendToUsers(Collection $users, string $title, string $body, array $data = []): array
    {
        $targets = $users->filter(fn (User $u) => ! empty($u->fcm_token))->values();
        $sent = 0;
        $failed = 0;

        foreach ($targets as $user) {
            if ($this->sendToToken($user->fcm_token, $title, $body, $data)) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'recipients' => $targets->count(),
            'sent' => $sent,
            'failed' => $failed,
        ];
    }

    public function sendToToken(string $token, string $title, string $body, array $data = []): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $creds = json_decode((string) file_get_contents($this->credentialsPath()), true);
        $accessToken = $this->getAccessToken($creds);
        if (! $accessToken) {
            return false;
        }

        $projectId = $creds['project_id'];
        $stringData = array_map(fn ($v) => (string) $v, $data);

        try {
            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => $stringData,
                        'android' => [
                            'priority' => 'high',
                            'notification' => [
                                'channel_id' => 'preasence_reminders_v2',
                                'sound' => 'default',
                            ],
                        ],
                    ],
                ]);
        } catch (\Throwable $e) {
            Log::warning('FCM send exception', ['error' => $e->getMessage()]);

            return false;
        }

        if (! $response->successful()) {
            Log::warning('FCM send failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        }

        return true;
    }

    private function getAccessToken(array $creds): ?string
    {
        return Cache::remember('fcm_oauth_access_token', 3000, function () use ($creds) {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = $this->base64UrlEncode(json_encode([
                'iss' => $creds['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signingInput = "{$header}.{$claim}";
            $signature = '';
            $signed = @openssl_sign($signingInput, $signature, $creds['private_key'], OPENSSL_ALGO_SHA256);
            if (! $signed) {
                return null;
            }

            $jwt = $signingInput.'.'.$this->base64UrlEncode($signature);

            try {
                $res = Http::asForm()
                    ->timeout(10)
                    ->post('https://oauth2.googleapis.com/token', [
                        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                        'assertion' => $jwt,
                    ]);
            } catch (\Throwable $e) {
                Log::warning('FCM OAuth token request failed', ['error' => $e->getMessage()]);

                return null;
            }

            if (! $res->successful()) {
                Log::warning('FCM OAuth token error response', ['status' => $res->status()]);

                return null;
            }

            return $res->json('access_token');
        });
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
