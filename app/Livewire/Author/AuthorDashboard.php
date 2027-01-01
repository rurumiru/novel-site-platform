<?php

namespace App\Livewire\Author;

use App\Models\ChapterError;
use App\Models\Novel;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class AuthorDashboard extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function delete($id)
    {
        $novel = Novel::findOrFail($id);
        if ($novel->user_id !== Auth::id() && ! Auth::user()->hasRole(['super_admin', 'moderator'])) {
            session()->flash('error', 'Нет прав на удаление.');

            return;
        }
        $novel->delete();
        $this->resetPage();
        session()->flash('success', 'Новелла удалена.');
    }

    public function render()
    {
        $user = Auth::user();
        $accessible = Novel::where(fn ($q) => $q->where('user_id', $user->id)
            ->orWhereHas('editors', fn ($editor) => $editor->whereKey($user->id)));
        $errorCount = ChapterError::where('status', 'new')
            ->whereHas('chapter', fn ($q) => $q->whereIn('novel_id', (clone $accessible)->select('id')))->count();
        $own = $user->novels()->select(['id', 'views'])->withCount('chapters')->get();
        $stats = ['Книги' => $own->count(), 'Главы' => $own->sum('chapters_count'), 'Просмотры' => $own->sum('views')];
        $search = mb_substr(trim($this->search), 0, 100);
        $novels = $accessible
            ->when($search !== '', fn ($query) => \App\Services\BookSearch::matches($query, $search, ['title']))
            ->when($this->filter === 'published', fn ($q) => $q->where('is_published', true))
            ->when($this->filter === 'unpublished', fn ($q) => $q->where('is_published', false))
            ->when($this->filter === 'shared', fn ($q) => $q->where('user_id', '!=', $user->id))
            ->with('publisher:id,name')->withCount(['chapters', 'ratings'])->withAvg('ratings', 'score')
            ->latest('updated_at')->orderByDesc('id')->paginate(10);

        return view('livewire.author.author-dashboard', compact('stats', 'errorCount', 'novels', 'user'))
            ->layout('layouts.app')->title('Кабинет автора');
    }
}
