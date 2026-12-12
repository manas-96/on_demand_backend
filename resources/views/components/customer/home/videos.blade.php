@props(['videos'])
{{-- Admin-managed service demo videos, played in a dialog. --}}
@if ($videos)
    <section class="wrap py-16" x-data="videoPlayer">
        <div class="mb-8 flex flex-col gap-2">
            <h2 class="text-[clamp(28px,3vw,36px)] font-extrabold tracking-[-0.025em]">Watch service demos</h2>
            <p class="text-base text-body">See what a visit looks like before you book.</p>
        </div>
        <div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-5">
            @foreach ($videos as $video)
                <button type="button" x-on:click="open(@js($video))" class="lift flex cursor-pointer flex-col overflow-hidden rounded-[20px] border border-line bg-white text-left text-ink">
                    <span class="relative grid aspect-video w-full place-items-center bg-sky bg-cover bg-center"
                          @if ($video['thumbnail']) style="background-image: url('{{ $video['thumbnail'] }}')" @endif>
                        <span class="grid size-[60px] place-items-center rounded-full bg-white text-brand shadow-[0_8px_20px_rgba(15,23,42,.15)]"><x-customer.icon name="play" :size="24" /></span>
                    </span>
                    <span class="flex flex-col gap-1 px-5 py-[18px]">
                        <span class="text-base font-bold">{{ $video['title'] }}</span>
                        <span class="text-[13px] text-muted">{{ $video['category'] }}</span>
                    </span>
                </button>
            @endforeach
        </div>

        <dialog x-ref="dialog" x-on:close="onClosed()" x-on:click.self="close()" aria-label="Service demo video"
                class="m-auto w-[min(960px,calc(100vw-32px))] overflow-visible bg-transparent p-0 backdrop:bg-slate-900/75">
            <div class="flex flex-col gap-3">
                <div class="flex items-center justify-between gap-3 text-white">
                    <span class="truncate font-bold" x-text="video?.title"></span>
                    <button type="button" x-on:click="close()" aria-label="Close video" class="press grid size-11 flex-none cursor-pointer place-items-center rounded-full bg-white/15 hover:bg-white/25"><x-customer.icon name="x" /></button>
                </div>
                <div class="aspect-video w-full overflow-hidden rounded-2xl bg-black">
                    <template x-if="embedUrl">
                        <iframe x-bind:src="embedUrl" x-bind:title="video?.title" class="size-full" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
                    </template>
                    <template x-if="video && !embedUrl">
                        <video x-bind:src="video.src" controls autoplay class="size-full"></video>
                    </template>
                </div>
            </div>
        </dialog>
    </section>
@endif
