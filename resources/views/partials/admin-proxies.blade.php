<div class="{{ $card }} mx-auto max-w-3xl space-y-3">
    <div class="flex flex-wrap items-center gap-2">
        <select wire:model="newProxyId" class="{{ $input }} min-w-0 flex-1" aria-label="Vertreter">
            <option value="">Vertreter</option>
            @foreach ($this->approvedUsers as $u)
                <option value="{{ $u->id }}">{{ $u->name }}</option>
            @endforeach
        </select>
        <span class="text-sm">tippt für</span>
        <select wire:model="newTargetId" class="{{ $input }} min-w-0 flex-1" aria-label="Vertretener Nutzer">
            <option value="">Nutzer</option>
            @foreach ($this->approvedUsers as $u)
                <option value="{{ $u->id }}">{{ $u->name }}</option>
            @endforeach
        </select>
        <button wire:click="addProxy" class="{{ $button }}">Anlegen</button>
    </div>
    @forelse ($this->proxies as $p)
        <div wire:key="proxy-{{ $p->id }}" class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-200 pt-3">
            <span><strong>{{ $p->proxy->name }}</strong> tippt für <strong>{{ $p->user->name }}</strong>{{ $p->status === 'pending' ? ' (offen)' : '' }}</span>
            <span class="flex gap-2">
                @if ($p->status === 'pending')
                    <button wire:click="approveProxy({{ $p->id }})" class="{{ $button }}">Annehmen</button>
                @endif
                <button wire:click="removeProxy({{ $p->id }})" wire:confirm="Wirklich entfernen?" class="{{ $button }}">{{ $p->status === 'pending' ? 'Ablehnen' : 'Beenden' }}</button>
            </span>
        </div>
    @empty
        <p class="text-center text-gray-600">Keine Vertretungen.</p>
    @endforelse
</div>
