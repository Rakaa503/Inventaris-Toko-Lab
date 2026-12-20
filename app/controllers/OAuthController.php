<?php

declare(strict_types=1);

use League\OAuth2\Client\Provider\Google;
use League\OAuth2\Client\Provider\Github;
use GuzzleHttp\Client;

final class OAuthController
{
    public function __construct(
        private AuthService $auth,
        private OAuthRepository $oauth
    ) {
    }

    private function provider(string $name): object
    {
        if ($name === 'google') {
            $clientId = trim(Env::get('GOOGLE_CLIENT_ID', ''));
            $clientSecret = trim(Env::get('GOOGLE_CLIENT_SECRET', ''));

            if ($clientId === '' || $clientSecret === '') {
                throw new RuntimeException(
                    'Konfigurasi Google OAuth belum lengkap.'
                );
            }

            return new Google([
                'clientId' => $clientId,
                'clientSecret' => $clientSecret,
                'redirectUri' => url('oauth/google/callback'),
            ]);
        }

        if ($name === 'github') {
            $clientId = trim(Env::get('GITHUB_CLIENT_ID', ''));
            $clientSecret = trim(Env::get('GITHUB_CLIENT_SECRET', ''));

            if ($clientId === '' || $clientSecret === '') {
                throw new RuntimeException(
                    'Konfigurasi GitHub OAuth belum lengkap.'
                );
            }

            return new Github([
                'clientId' => $clientId,
                'clientSecret' => $clientSecret,
                'redirectUri' => url('oauth/github/callback'),
            ]);
        }

        throw new InvalidArgumentException('Provider OAuth tidak dikenal.');
    }

    public function redirect(string $name): void
    {
        try {
            if ($this->auth->isAuthenticated()) {
                $this->go('/');
            }

            if ($name === 'google') {
                $pendingItemId = filter_var(
                    $_GET['pending_item_id'] ?? $_SESSION['catalog_login_item'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (is_int($pendingItemId) && $pendingItemId > 0) {
                    $_SESSION['oauth_pending_catalog_item'] = $pendingItemId;
                    $_SESSION['catalog_login_item'] = $pendingItemId;
                }
            }

            $provider = $this->provider($name);

            $state = bin2hex(random_bytes(32));

            $_SESSION['oauth_state_' . $name] = $state;
            $_SESSION['oauth_state_time_' . $name] = time();

            $options = ['state' => $state];

            if ($name === 'github') {
                $options['scope'] = ['user:email'];
            }

            $authorizationUrl = $provider->getAuthorizationUrl($options);

            header('Location: ' . $authorizationUrl, true, 302);
            exit;
        } catch (Throwable $exception) {
            error_log('[OAuth] Start failed: ' . $exception->getMessage());
            $this->fail();
        }
    }

    public function callback(string $name): void
    {
        try {
            if (isset($_GET['error'])) {
                throw new RuntimeException('Login OAuth dibatalkan.');
            }

            $state = $_GET['state'] ?? '';
            $savedState = $_SESSION['oauth_state_' . $name] ?? '';
            $stateTime = $_SESSION['oauth_state_time_' . $name] ?? 0;

            unset(
                $_SESSION['oauth_state_' . $name],
                $_SESSION['oauth_state_time_' . $name]
            );

            if (
                !is_string($state)
                || !is_string($savedState)
                || $savedState === ''
                || !hash_equals($savedState, $state)
                || !is_int($stateTime)
                || $stateTime > time()
                || time() - $stateTime > 600
            ) {
                throw new RuntimeException('Validasi OAuth state gagal.');
            }

            $code = $_GET['code'] ?? '';

            if (!is_string($code) || $code === '') {
                throw new RuntimeException(
                    'Authorization code tidak ditemukan.'
                );
            }

            $provider = $this->provider($name);

            $token = $provider->getAccessToken('authorization_code', [
                'code' => $code,
            ]);

            $owner = $provider->getResourceOwner($token);
            $data = $owner->toArray();

            $providerId = (string) ($data['sub'] ?? $data['id'] ?? '');

            $email = '';
            $verified = false;
            $displayName = trim((string) ($data['name'] ?? ''));
            $username = '';

            if ($name === 'google') {
                $email = strtolower(
                    trim((string) ($data['email'] ?? ''))
                );

                $emailVerified = $data['email_verified'] ?? false;

                $verified = $emailVerified === true
                    || $emailVerified === 'true';

                $username = strstr($email, '@', true) ?: 'googleuser';
            } elseif ($name === 'github') {
                $username = (string) (
                    $data['login'] ?? $owner->getNickname() ?? 'githubuser'
                );

                // Selalu periksa email melalui endpoint resmi GitHub.
                $client = new Client(['timeout' => 10]);

                $response = $client->get(
                    'https://api.github.com/user/emails',
                    [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $token->getToken(),
                            'Accept' => 'application/vnd.github+json',
                            'User-Agent' => 'LabStock',
                        ],
                    ]
                );

                $emails = json_decode(
                    (string) $response->getBody(),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                if (!is_array($emails)) {
                    throw new RuntimeException(
                        'Respons email GitHub tidak valid.'
                    );
                }

                foreach ($emails as $entry) {
                    if (
                        is_array($entry)
                        && ($entry['primary'] ?? false) === true
                        && ($entry['verified'] ?? false) === true
                        && isset($entry['email'])
                        && is_string($entry['email'])
                    ) {
                        $email = strtolower(trim($entry['email']));
                        $verified = true;
                        break;
                    }
                }
            }

            if (
                $providerId === ''
                || !$verified
                || !filter_var($email, FILTER_VALIDATE_EMAIL)
            ) {
                throw new RuntimeException(
                    'Provider tidak memberikan email terverifikasi.'
                );
            }

            if ($displayName === '') {
                $displayName = $username;
            }

            $user = $this->oauth->findOrCreate(
                $name,
                $providerId,
                $displayName,
                $email,
                $username
            );

            if (!$user->isActive || $user->role !== Role::VIEWER) {
                throw new RuntimeException(
                    'OAuth hanya diizinkan untuk akun viewer yang aktif.'
                );
            }

            $this->auth->loginWithUser($user);

            if ($name === 'google') {
                $pendingItemId = filter_var(
                    $_SESSION['oauth_pending_catalog_item'] ?? null,
                    FILTER_VALIDATE_INT
                );

                if (is_int($pendingItemId) && $pendingItemId > 0) {
                    $_SESSION['pending_catalog_item'] = $pendingItemId;
                }

                unset(
                    $_SESSION['oauth_pending_catalog_item'],
                    $_SESSION['catalog_login_item'],
                    $_SESSION['catalog_login_open'],
                    $_SESSION['catalog_login_error']
                );
            }

            $this->go('/');
        } catch (Throwable $exception) {
            error_log(
                '[OAuth ' . $name . '] ' . $exception->getMessage()
            );

            if (
                $name === 'google'
                && !empty($_SESSION['oauth_pending_catalog_item'])
            ) {
                $_SESSION['catalog_login_item'] =
                    (int) $_SESSION['oauth_pending_catalog_item'];
                $_SESSION['catalog_login_open'] = true;
                $_SESSION['catalog_login_error'] =
                    'Login Google gagal atau dibatalkan. Silakan coba lagi.';

                unset($_SESSION['oauth_pending_catalog_item']);

                header('Location: ' . url('catalog?login=1'), true, 303);
                exit;
            }

            $this->fail();
        }
    }

    private function fail(): never
    {
        header('Location: ' . url('login?oauth_error=1'), true, 303);
        exit;
    }

    private function go(string $path): never
    {
        header('Location: ' . url($path), true, 303);
        exit;
    }
}