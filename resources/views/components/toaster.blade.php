{{-- Notifikasi singkat (toast). Dipicu dari Livewire: $this->dispatch('toast', message: '...', type: 'success') --}}
<div x-data="{
        items: [],
        add(e) {
            const id = Date.now() + Math.random();
            this.items.push({ id, message: e.message, type: e.type ?? 'success' });
            setTimeout(() => this.items = this.items.filter(i => i.id !== id), 4000);
        }
     }"
     x-init="@if (session('toast')) add(@js(session('toast'))) @endif"
     x-on:toast.window="add($event.detail)"
     class="pointer-events-none fixed inset-x-0 bottom-4 z-[60] flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6">
    <template x-for="item in items" :key="item.id">
        <div x-transition.opacity.duration.200ms
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl bg-tinta px-4 py-3 text-sm text-white shadow-2xl">
            <span class="mt-0.5 size-2.5 shrink-0 rounded-full"
                  :class="{ 'bg-emerald-400': item.type === 'success', 'bg-rose-400': item.type === 'error', 'bg-amber-400': item.type === 'warning', 'bg-sky-400': item.type === 'info' }"></span>
            <p class="flex-1" x-text="item.message"></p>
            <button type="button" class="text-white/50 hover:text-white" x-on:click="items = items.filter(i => i.id !== item.id)">&times;</button>
        </div>
    </template>
</div>
