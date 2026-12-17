@props(['invite'])
<label class="ctl q">
    <x-icone nom="search" :taille="16" />
    <input type="search" name="q" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="{{ $invite }}" aria-label="{{ $invite }}">
</label>
