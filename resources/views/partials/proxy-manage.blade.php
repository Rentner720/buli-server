<div x-data="{ open: false }" class="mb-4 text-center">
    <button type="button" x-on:click="open = !open" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-600">
        Vertretungen
    </button>
    <div x-show="open" x-cloak style="display: none;" class="mt-3 space-y-3 rounded-2xl border border-gray-300 bg-white p-4 text-left text-sm shadow-sm">
        <div class="flex flex-wrap gap-2">
            <select wire:model="requestUserId" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2" aria-label="Nutzer">
                <option value="">Für wen möchtest du tippen?</option>
                @foreach ($this->proxyCandidates as $candidate)
                    <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
                @endforeach
            </select>
            <button type="button" wire:click="requestProxy" class="rounded-lg bg-bundesliga px-4 py-2 font-bold text-white">Anfragen</button>
        </div>
        @foreach ($this->myProxies as $p)
            <div wire:key="my-proxy-{{ $p->id }}" class="flex items-center justify-between gap-2 border-t border-gray-200 pt-2">
                <span>
                    {{ $p->proxy_id === auth()->id() ? 'Du tippst für '.$p->user->name : $p->proxy->name.' tippt für dich' }}
                    @if ($p->status === 'pending') <em class="text-gray-500">(wartet auf Admin)</em> @endif
                </span>
                <button type="button" wire:click="endProxy({{ $p->id }})" wire:confirm="Vertretung beenden?" class="font-bold text-bundesliga">Beenden</button>
            </div>
        @endforeach
    </div>
</div>
