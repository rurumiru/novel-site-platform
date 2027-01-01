<?php

namespace App\Filament\Widgets;

use App\Models\ChapterError;
use App\Models\EmailChangeRequest;
use App\Models\Novel;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Schema;

class ApprovalQueuesWidget extends Widget
{
    protected string $view = 'filament.widgets.approval-queues';

    protected static ?int $sort = -2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    protected function getViewData(): array
    {
        $queues = [];

        $queues[] = [
            'label' => 'Книги на проверке',
            'icon' => 'fa-book',
            'count' => Novel::where('moderation_status', 'pending')->count(),
            'href' => url('/admin/novels?filters[pending][isActive]=1'),
        ];

        $queues[] = [
            'label' => 'Ошибки в главах',
            'icon' => 'fa-flag',
            'count' => ChapterError::where('status', 'new')->count(),
            'href' => url('/admin/chapter-errors?filters[status][value]=new'),
        ];

        if (Schema::hasColumn('users', 'bio_pending')) {
            $bioCount = User::whereNotNull('bio_pending')->where('bio_pending', '!=', '')->count();
            $queues[] = [
                'label' => 'Описания профилей',
                'icon' => 'fa-user-pen',
                'count' => $bioCount,
                'href' => url('/admin/users?filters[bio_pending][isActive]=1'),
            ];
        }

        if (Schema::hasTable('email_change_requests')) {
            $emailChanges = EmailChangeRequest::where('status', 'awaiting_admin')->count();
            $queues[] = [
                'label' => 'Смена email',
                'icon' => 'fa-envelope',
                'count' => $emailChanges,
                'href' => url('/admin/email-change-requests'),
            ];
        }

        return [
            'queues' => $queues,
            'totalPending' => array_sum(array_column($queues, 'count')),
        ];
    }
}
