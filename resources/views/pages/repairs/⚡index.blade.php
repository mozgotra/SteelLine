<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Мои заявки')] class extends Component {
    #[Computed]
    public function repairs()
    {
        return Auth::user()
            ->repairs()
            ->with('status')
            ->latest()
            ->get();
    }
};
session()->flash('success', 'Заявка подана. Статус заявки — «новая».');

?>

<section class="mx-auto w-full max-w-2xl">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <flux:heading size="xl" level="1">Мои заявки</flux:heading>

        <flux:button :href="route('repairs.create')" variant="primary" icon="plus" wire:navigate>
            Подать заявку
        </flux:button>
    </div>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle" class="mb-6">
            {{ session('success') }}
        </flux:callout>
    @endif

    @if ($this->repairs->isEmpty())
        <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
            <flux:heading level="2" class="mb-1">Заявок пока нет</flux:heading>
            <flux:text>Нажмите «Подать заявку», чтобы сообщить о неисправности оборудования.</flux:text>
        </div>
    @else
        <div class="space-y-4">
            @foreach ($this->repairs as $repair)
                <x-repair-card :$repair :key="$repair->id" />
            @endforeach
        </div>
    @endif
</section>
