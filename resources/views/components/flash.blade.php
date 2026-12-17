<div class="toasts" aria-live="polite">
    @if (session('succes'))
        <div class="toast" role="status" data-auto-fermeture>
            <x-icone nom="ok" /><span>{{ session('succes') }}</span>
            <button type="button" data-fermer aria-label="Fermer">×</button>
        </div>
    @endif
    @if (session('erreur'))
        <div class="toast ko" role="alert">
            <x-icone nom="warn" /><span>{{ session('erreur') }}</span>
            <button type="button" data-fermer aria-label="Fermer">×</button>
        </div>
    @endif
</div>
