@if ($this->proxyTargets->isNotEmpty())
    <div class="mx-auto mb-4 w-full max-w-3xl">
        <label class="flex items-center justify-center gap-2 text-sm font-bold text-gray-700">
            Tippen für:
            <select wire:model.live="actingFor" class="rounded-lg border border-bundesliga/40 bg-white px-3 py-2 text-sm font-bold">
                <option value="{{ auth()->id() }}" @selected(!$actingFor)>Mich</option>
                @foreach ($this->proxyTargets as $target)
                    <option value="{{ $target->id }}" @selected($actingFor === $target->id)>{{ $target->name }}</option>
                @endforeach
            </select>
        </label>
        @if ($this->actingForName)
            <p role="status" class="mt-3 rounded-xl border-2 border-yellow-500 bg-yellow-50 px-4 py-3 text-center text-sm font-extrabold text-yellow-900">
                Du tippst gerade für {{ $this->actingForName }}
            </p>
        @endif
    </div>
@endif
