@props(['ton' => '', 'icone' => 'info'])
<div class="note {{ $ton }}"><x-icone :nom="$icone" /><span>{{ $slot }}</span></div>
