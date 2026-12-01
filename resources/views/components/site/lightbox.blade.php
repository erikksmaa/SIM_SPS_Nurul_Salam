{{--
    Penampil foto global. Buka dengan:
    $dispatch('lightbox', { items: [{ src, title, caption }], index: 0 })
    Panah kiri/kanan atau geser untuk berpindah, Esc untuk menutup.
--}}
<div x-data="siteLightbox" x-on:lightbox.window="show($event.detail)" x-show="open" x-cloak
     x-on:keydown.escape.window="close()" x-on:keydown.left.window="open && prev()" x-on:keydown.right.window="open && next()"
     x-transition.opacity x-trap.noscroll="open"
     class="fixed inset-0 z-[60] flex flex-col bg-tinta/95 p-4 sm:p-8" role="dialog" aria-modal="true" aria-label="Penampil foto">
    <div class="flex items-center justify-between text-white">
        <p class="text-sm text-white/70" x-show="items.length > 1"><span x-text="index + 1"></span> / <span x-text="items.length"></span></p>
        <button type="button" x-ref="close" x-on:click="close()" class="ml-auto flex size-11 items-center justify-center rounded-full bg-white/10 hover:bg-white/20" aria-label="Tutup">
            <x-icon name="x" class="size-6" />
        </button>
    </div>
    <div class="relative flex min-h-0 flex-1 items-center justify-center" x-on:click.self="close()"
         x-on:touchstart.passive="touchStart($event)" x-on:touchend.passive="touchEnd($event)">
        <button type="button" x-show="items.length > 1" x-on:click="prev()" class="absolute left-0 z-10 flex size-11 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Foto sebelumnya">
            <x-icon name="chevron-left" class="size-6" />
        </button>
        <img :src="current.src" :alt="current.title || ''" class="max-h-full max-w-full rounded-2xl object-contain shadow-2xl">
        <button type="button" x-show="items.length > 1" x-on:click="next()" class="absolute right-0 z-10 flex size-11 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Foto berikutnya">
            <x-icon name="chevron-right" class="size-6" />
        </button>
    </div>
    <p class="mt-4 text-center text-white" x-show="current.title || current.caption">
        <span class="font-semibold" x-text="current.title"></span> <span class="text-white/70" x-text="current.caption"></span>
    </p>
</div>
