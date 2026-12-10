<?php

declare(strict_types=1);

final class PublicController extends Controller
{
    public function home(): void
    {
        $this->render(
            'public/home',
            [
                'pageTitle' => 'LabStock - Sistem Inventaris Laboratorium',
                'description' => 'Kelola inventaris laboratorium secara terstruktur, transparan, dan efisien.',
            ],
            'layouts/public'
        );
    }
}