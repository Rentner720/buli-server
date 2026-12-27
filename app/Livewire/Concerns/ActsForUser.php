<?php

namespace App\Livewire\Concerns;

use App\Models\ChangeLog;
use App\Models\Fixture;
use App\Models\Prediction;
use App\Models\ProxyPermission;
use App\Models\Team;
use App\Models\User;
use Livewire\Attributes\Url;

trait ActsForUser
{
    #[Url(as: 'fuer')]
    public ?int $actingFor = null;

    public ?int $requestUserId = null;

    private function mayActFor(int $userId): bool
    {
        return ProxyPermission::where('proxy_id', auth()->id())
            ->where('user_id', $userId)
            ->where('status', 'approved')
            ->exists();
    }

    /** Drops an invalid selection from the address when the page is opened. */
    protected function sanitizeActingFor(): void
    {
        if ($this->actingFor && !$this->mayActFor($this->actingFor)) {
            $this->actingFor = null;
        }
    }

    /** The user whose tips are shown and saved. Checked on every use. */
    public function targetId(): int
    {
        if (!$this->actingFor || $this->actingFor === auth()->id()) {
            return auth()->id();
        }

        abort_unless($this->mayActFor($this->actingFor), 403);

        return $this->actingFor;
    }

    public function updatedActingFor(): void
    {
        if ($this->actingFor === auth()->id()) {
            $this->actingFor = null;
        }

        $this->targetId();
        $this->actingForChanged();
    }

    public function getActingForNameProperty(): ?string
    {
        return $this->targetId() === auth()->id() ? null : User::find($this->actingFor)?->name;
    }

    public function getProxyTargetsProperty()
    {
        return ProxyPermission::with('user')
            ->where('proxy_id', auth()->id())
            ->where('status', 'approved')
            ->get()->pluck('user')->sortBy('name');
    }

    public function getMyProxiesProperty()
    {
        return ProxyPermission::with(['proxy', 'user'])
            ->where('proxy_id', auth()->id())
            ->orWhere('user_id', auth()->id())
            ->get();
    }

    public function getProxyCandidatesProperty()
    {
        return User::where('approved', true)
            ->whereKeyNot(auth()->id())
            ->whereNotIn('id', ProxyPermission::where('proxy_id', auth()->id())->pluck('user_id'))
            ->orderBy('name')
            ->get();
    }

    public function requestProxy(): void
    {
        if (!$this->requestUserId || !$this->proxyCandidates->contains('id', $this->requestUserId)) {
            return;
        }

        ProxyPermission::firstOrCreate(['proxy_id' => auth()->id(), 'user_id' => $this->requestUserId]);
        $this->requestUserId = null;
    }

    public function endProxy(int $id): void
    {
        ProxyPermission::whereKey($id)
            ->where(fn ($q) => $q->where('proxy_id', auth()->id())->orWhere('user_id', auth()->id()))
            ->delete();

        if ($this->actingFor && !$this->mayActFor($this->actingFor)) {
            $this->actingFor = null;
            $this->actingForChanged();
        }
    }

    protected function storePrediction(Fixture $fixture, int $home, int $away): void
    {
        $prediction = Prediction::firstOrNew(['user_id' => $this->targetId(), 'fixture_id' => $fixture->id]);
        $before = $prediction->exists ? "{$prediction->home_score}:{$prediction->away_score}" : null;
        $prediction->fill(['home_score' => $home, 'away_score' => $away]);

        if (!$prediction->isDirty()) {
            return;
        }

        $prediction->save();

        $this->logProxy(
            (int) $fixture->season,
            "Spieltag {$fixture->matchday}, {$fixture->homeTeam->short_name} – {$fixture->awayTeam->short_name}",
            $before,
            "{$home}:{$away}",
        );
    }

    protected function logProxyTable(int $season, array $before, array $after): void
    {
        $before = array_map('intval', $before);

        if ($before === $after) {
            return;
        }

        $names = Team::pluck('short_name', 'id');
        $list = fn (array $ids) => $ids
            ? collect($ids)->map(fn ($id, $i) => ($i + 1).'. '.$names[$id])->implode(', ')
            : null;

        $this->logProxy($season, 'Sondertipp', $list($before), $list($after));
    }

    /** Only logs changes made for somebody else. */
    private function logProxy(int $season, string $item, ?string $before, string $after): void
    {
        if ($this->targetId() === auth()->id()) {
            return;
        }

        ChangeLog::create([
            'type' => 'proxy',
            'admin_id' => auth()->id(),
            'admin_name' => auth()->user()->name,
            'season' => $season,
            'summary' => "Für {$this->actingForName}: {$item}",
            'details' => ['changes' => [['item' => $item, 'before' => $before, 'after' => $after]], 'payouts' => []],
        ]);
    }
}
