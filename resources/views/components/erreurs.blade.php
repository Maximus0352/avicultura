@if ($errors->any())
    <div style="padding:16px 22px 0">
        <x-note ton="ko" icone="warn">
            Le formulaire n'a pas été enregistré. Corrigez les champs signalés.
            @foreach ($slot->isEmpty() ? [] : [$slot] as $detail) {{ $detail }} @endforeach
        </x-note>
    </div>
@endif
