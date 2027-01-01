<form method="post" class="ra-remove" action="{{ route('library.remove',[$kind,$id]) }}"
      onsubmit="return confirm(this.dataset.question)" data-question="{{ $question }}">
    @csrf @method('DELETE')
    <button type="submit" title="{{ $action }}" aria-label="{{ $action }} — {{ $itemName }}"><i class="fa-solid fa-{{ $icon }}"></i></button>
</form>
