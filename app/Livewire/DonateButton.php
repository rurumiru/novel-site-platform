<?php
namespace App\Livewire;

use Livewire\Component;
use App\Models\Novel;
use App\Models\Donation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DonateButton extends Component {
    public Novel $novel;
    public bool $open = false;
    public int $amount = 100;
    public string $message = '';
    public bool $isAnonymous = false;
    public ?string $error = null;

    protected $rules = [
        'amount' => 'required|integer|min:10|max:100000',
        'message' => 'nullable|string|max:280',
    ];

    protected $messages = [
        'amount.min' => 'Минимум 10 ₽',
        'amount.max' => 'Максимум 100 000 ₽',
        'message.max' => 'Сообщение до 280 символов',
    ];

    public function mount(Novel $novel) {
        $this->novel = $novel;
    }

    public function begin(): void
    {
        $this->resetValidation();
        $this->error = null;
        $this->open = true;
    }

    public function donate() {
        $this->error = null;

        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $this->validate();

        $user = Auth::user();
        if ($user->id === $this->novel->user_id) {
            $this->error = 'Нельзя задонатить самому себе.';
            return;
        }

        $sent = DB::transaction(function () use ($user) {
            $author = $this->novel->publisher;
            if (!$author || !$user->newQuery()->whereKey($user->id)->where('balance', '>=', $this->amount)
                ->decrement('balance', $this->amount)) {
                return false;
            }
            $author->increment('balance', $this->amount);
            Donation::create([
                'user_id'      => $user->id,
                'novel_id'     => $this->novel->id,
                'author_id'    => $this->novel->user_id,
                'amount'       => $this->amount,
                'message'      => trim($this->message) ?: null,
                'is_anonymous' => $this->isAnonymous,
                'status'       => 'completed',
            ]);
            return true;
        }, 3);
        if (!$sent) {
            $this->error = 'Перевод не выполнен. Проверьте баланс в профиле.';
            return;
        }

        try {
            \App\Services\TrustLevelService::recalculateFor($user);
        } catch (\Throwable $e) {  }

        $donatedAmount = $this->amount;

        $this->open = false;
        $this->message = '';
        $this->amount = 100;
        $this->dispatch('donation-completed');
        session()->flash('donation_ok', 'Спасибо за поддержку! Автор получил ' . number_format($donatedAmount, 0, '.', ' ') . ' ₽.');
    }

    public function render() {
        $paid = Donation::where('novel_id', $this->novel->id)->where('status', 'completed');
        $mine = Auth::check() ? (clone $paid)->where('user_id', Auth::id())->sum('amount') : 0;
        $leaders = $paid->where('is_anonymous', false)->selectRaw('user_id, SUM(amount) as total')
            ->groupBy('user_id')->orderByDesc('total')->orderBy('user_id')->with('user:id,name')->limit(5)->get();

        return view('livewire.donate-button', compact('mine', 'leaders'));
    }
}
