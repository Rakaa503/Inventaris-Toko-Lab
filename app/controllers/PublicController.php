<?php

declare(strict_types=1);

final class PublicController extends Controller
{
    public function __construct(
        private AuthService $auth
    ) {
    }

    public function home(): void
    {
        $user = $this->auth->currentUser();

        $this->render(
            'public/home',
            [
                'pageTitle' => 'LabStock - Sistem Inventaris Laboratorium',
                'description' => 'Kelola inventaris laboratorium secara terstruktur, transparan, dan efisien.',
                'currentUser' => $user,
            ],
            'layouts/public'
        );
    }
}