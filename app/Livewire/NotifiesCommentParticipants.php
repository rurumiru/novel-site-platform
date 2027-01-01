<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;

trait NotifiesCommentParticipants
{
    protected function afterCommentPosted(\App\Models\Comment $comment): void
    {
        try { $this->notifyAboutNewComment($comment); }
        catch (\Throwable $e) { \Log::warning('NewCommentNotification failed: ' . $e->getMessage()); }

        try { \App\Services\TrustLevelService::recalculateFor(Auth::user()); }
        catch (\Throwable $e) {}
    }

    private function notifyAboutNewComment(\App\Models\Comment $comment): void {
        $actorId = Auth::id();

        $ownerId = null;
        $target = $comment->commentable;
        if ($target instanceof \App\Models\Chapter) {
            $ownerId = $target->novel?->user_id;
        } elseif ($target instanceof \App\Models\Novel) {
            $ownerId = $target->user_id;
        } elseif ($target instanceof \App\Models\Review) {
            $ownerId = $target->user_id;
        } elseif (isset($target->user_id)) {
            $ownerId = $target->user_id;
        }

        if ($ownerId && $ownerId !== $actorId) {
            $owner = \App\Models\User::find($ownerId);
            if ($owner) {
                $owner->notify(new \App\Notifications\NewCommentNotification($comment, 'on_content'));
            }
        }

        if ($comment->parent_id) {
            $parent = \App\Models\Comment::find($comment->parent_id);
            if ($parent && $parent->user_id && $parent->user_id !== $actorId && $parent->user_id !== $ownerId) {
                $parentOwner = \App\Models\User::find($parent->user_id);
                if ($parentOwner) {
                    $parentOwner->notify(new \App\Notifications\NewCommentNotification($comment, 'reply'));
                }
            }
        }
    }
}
