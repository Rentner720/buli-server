<?php

namespace App\Livewire\Concerns;

use App\Models\ProxyPermission;
use App\Models\User;

/** Admin actions. Access is protected by the admin component's boot(). */
trait ManagesProxies
{
    public ?int $newProxyId = null;

    public ?int $newTargetId = null;

    public string $logType = 'admin';

    public function getProxiesProperty()
    {
        return ProxyPermission::with(['proxy', 'user'])->orderByDesc('status')->orderBy('created_at')->get();
    }

    public function getApprovedUsersProperty()
    {
        return User::where('approved', true)->orderBy('name')->get();
    }

    public function approveProxy(int $id): void
    {
        ProxyPermission::findOrFail($id)->update(['status' => 'approved', 'decided_by' => auth()->id(), 'decided_at' => now()]);
        $this->message = 'Vertretung angenommen.';
    }

    public function removeProxy(int $id): void
    {
        ProxyPermission::whereKey($id)->delete();
        $this->message = 'Vertretung entfernt.';
    }

    public function addProxy(): void
    {
        $ids = $this->approvedUsers->pluck('id');

        if ($this->newProxyId === $this->newTargetId || !$ids->contains($this->newProxyId) || !$ids->contains($this->newTargetId)) {
            $this->message = 'Bitte zwei verschiedene Nutzer wählen.';

            return;
        }

        $proxy = ProxyPermission::firstOrCreate(['proxy_id' => $this->newProxyId, 'user_id' => $this->newTargetId]);
        $this->approveProxy($proxy->id);
        $this->reset('newProxyId', 'newTargetId');
    }
}
