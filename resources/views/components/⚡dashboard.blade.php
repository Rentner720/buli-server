<?php

use Livewire\Component;

new class extends Component
{
};
?>

<div class="min-h-screen p-6">
    <h1 class="text-3xl font-bold">
        Bundesliga Tipps
    </h1>

    <p class="mt-2">
        Welcome, {{ auth()->user()->name }}!
    </p>
</div>