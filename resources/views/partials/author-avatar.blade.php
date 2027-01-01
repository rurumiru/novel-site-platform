<span class="author-face">
    @if($user->avatar)<img src="{{ $user->avatar_url }}" loading="lazy" alt="">
    @else{{ $user->initials }}@endif
</span>
