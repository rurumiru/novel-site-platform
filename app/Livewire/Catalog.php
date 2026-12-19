<?php
namespace App\Livewire;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Novel;
use App\Models\NovelPromotion;
use App\Models\Tag;
use App\Models\Setting;
use App\Services\GeoService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class Catalog extends Component {
    use WithPagination;

    public $genre = '';
    public $search = '';
    public $selectedTags = [];
    public $status = '';
    public $sort = 'latest';
    public $showFilters = false;
    
    public $year = '';
    public $author = '';
    public $country = '';

    protected $queryString = ['genre', 'search', 'selectedTags', 'status', 'sort', 'year', 'author', 'country'];

    public function mount() {
        if (request()->has('tags')) {
            $this->selectedTags = explode(',', request('tags'));
        }
    }

    public function toggleFilters() { $this->showFilters = !$this->showFilters; }
    public function resetFilters() {
        $this->genre = '';
        $this->search = '';
        $this->selectedTags = [];
        $this->status = '';
        $this->year = '';
        $this->author = '';
        $this->country = '';
        $this->resetPage();
    }
    public function toggleTag($tagId) {
        if (in_array($tagId, $this->selectedTags)) {
            $this->selectedTags = array_diff($this->selectedTags, [$tagId]);
        } else {
            $this->selectedTags[] = $tagId;
        }
        $this->resetPage();
    }

    public function setStatus(string $val) {
        $this->status = $this->status === $val ? '' : $val;
        $this->resetPage();
    }

    public function updated($propertyName) { $this->resetPage(); }

    public function render() {
        $query = Novel::where('is_published', true);

        if (GeoService::isRu(Request::ip())) {
            $query->where('is_restricted', false);
        }

        if (!Auth::check()) {
            $query->where('hide_from_guests', false);
            if (filter_var(Setting::retrieve('hide_adult_for_guests', '1'), FILTER_VALIDATE_BOOLEAN)) {
                $query->where('is_adult', false);
            }
        }

        if ($this->genre) {
            $query->whereHas('genres', fn ($q) => $q->whereKey((int) $this->genre));
        }


        if ($this->search) {
            $query->where(function($q) {
                $q->whereLike('title', '%' . $this->search . '%')
                  ->orWhereLike('author_name', '%' . $this->search . '%')
                  ->orWhereLike('original_author', '%' . $this->search . '%')
                  ->orWhereHas('publisher', fn ($p) => $p->whereLike('name', '%'.$this->search.'%'))
                  ->orWhereHas('tags', fn ($t) => $t->whereLike('name', '%'.$this->search.'%'));
            });
        }

        if (!empty($this->selectedTags)) {
            $query->whereHas('tags', function($q) {
                $q->whereIn('tags.id', $this->selectedTags);
            });
        }

        if ($this->status) $query->where('status', $this->status);
        if ($this->year) $query->where('release_year', (int) $this->year);
        if ($this->country) $query->whereLike('country', '%'.$this->country.'%');
        if ($this->author) {
            $query->where(fn ($q) => $q->whereLike('author_name', '%'.$this->author.'%')
                ->orWhereLike('original_author', '%'.$this->author.'%'));
        }

        $visibleNovels = clone $query;
        switch ($this->sort) {
            case 'popular': $query->orderBy('views', 'desc'); break;
            case 'rating': 
                $query->withCount(['ratings as average_rating' => function($q) {
                    $q->select(\DB::raw('coalesce(avg(score),0)'));
                }])->orderBy('average_rating', 'desc'); 
                break;
            default: $query->latest(); break;
        }

        $promotedIds = NovelPromotion::active()
            ->where('type', 'catalog_top')
            ->where('starts_at', '<=', now())
            ->pluck('novel_id');

        $promotedNovels = $promotedIds->isNotEmpty()
            ? $visibleNovels->whereIn('id', $promotedIds)->withCount('chapters')->get()
            : collect();

        return view('livewire.catalog', [
            'genres' => \App\Models\Genre::orderBy('name')->get(),
            'novels' => $query->with(['tags', 'genres', 'publisher'])->withCount('chapters')->paginate(12),
            'tags' => Tag::all(),
            'promotedNovels' => $promotedNovels,
        ])->layout('layouts.app')->title('Каталог');
    }
}
