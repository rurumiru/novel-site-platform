<?php

namespace App\Services;

use App\Models\Setting;

/** Public storefront rules, including related books and taxonomy links. */
final class BookVisibility
{
    private bool $guest;

    private bool $hideAdult;

    private bool $restricted;

    public function __construct()
    {
        $this->guest = auth()->guest();
        $this->hideAdult = $this->guest && filter_var(Setting::retrieve('hide_adult_for_guests', '1'), FILTER_VALIDATE_BOOLEAN);
        $this->restricted = GeoService::isRu(request()->ip());
    }

    public function books($query)
    {
        return $query->where('novels.is_published', true)
            ->when($this->restricted, fn ($q) => $q->where('novels.is_restricted', false))
            ->when($this->guest, fn ($q) => $q->where('novels.hide_from_guests', false))
            ->when($this->hideAdult, fn ($q) => $q->where('novels.is_adult', false));
    }

    public function genres($query)
    {
        return $query->where('genres.is_visible', true)
            ->when($this->hideAdult, fn ($q) => $q->where('genres.is_adult', false));
    }

    public function tags($query)
    {
        return $query->where('tags.is_visible', true)
            ->when($this->hideAdult, fn ($q) => $q->where('tags.is_adult', false))
            ->when($this->restricted, fn ($q) => $q->where('tags.is_restricted', false));
    }
}
