@props(['images', 'alt' => '', 'dimmed' => false])

@php $sliderId = 'slider-' . uniqid(); @endphp

@if ($images->isEmpty())
    <div style="width:100%;aspect-ratio:4/3;background:#e5e7eb;border-radius:8px;"></div>
@else
    <style>
        .slider-track::-webkit-scrollbar { display: none; }
        .slider-btn {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 40px; height: 40px; border-radius: 9999px; border: 0;
            background: rgba(255,255,255,.9); box-shadow: 0 1px 4px rgba(0,0,0,.3);
            font-size: 22px; line-height: 1; cursor: pointer; z-index: 2;
        }
    </style>

    <div id="{{ $sliderId }}" style="position:relative;">
        <div class="slider-track" tabindex="0" aria-label="Photos of {{ $alt }}"
             style="display:flex;overflow-x:auto;scroll-snap-type:x mandatory;border-radius:8px;background:#f3f4f6;scrollbar-width:none;outline:none;">
            @foreach ($images as $i => $image)
                <div style="flex:0 0 100%;scroll-snap-align:center;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;">
                    <img src="{{ $image->url }}"
                         alt="{{ $alt }} - photo {{ $i + 1 }}"
                         @if ($i > 0) loading="lazy" @endif
                         style="max-width:100%;max-height:100%;object-fit:contain;"
                         class="{{ $dimmed ? 'grayscale opacity-60' : '' }}">
                </div>
            @endforeach
        </div>

        @if ($images->count() > 1)
            <button type="button" data-prev class="slider-btn" style="left:8px;" aria-label="Previous photo">‹</button>
            <button type="button" data-next class="slider-btn" style="right:8px;" aria-label="Next photo">›</button>

            <span data-counter style="position:absolute;top:8px;right:8px;background:rgba(0,0,0,.6);color:#fff;font-size:12px;padding:2px 8px;border-radius:9999px;"></span>

            <div style="display:flex;justify-content:center;gap:6px;margin-top:10px;">
                @foreach ($images as $i => $image)
                    <button type="button" data-dot aria-label="Go to photo {{ $i + 1 }}"
                            style="width:8px;height:8px;border-radius:9999px;border:0;background:#111;opacity:.4;padding:0;cursor:pointer;"></button>
                @endforeach
            </div>

            <div style="display:flex;gap:8px;margin-top:10px;overflow-x:auto;">
                @foreach ($images as $i => $image)
                    <button type="button" data-thumb aria-label="Show photo {{ $i + 1 }}"
                            style="flex:0 0 auto;padding:0;border:0;background:none;cursor:pointer;border-radius:6px;">
                        <img src="{{ $image->thumb_url }}" alt=""
                             style="width:64px;height:64px;object-fit:cover;border-radius:6px;display:block;">
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($images->count() > 1)
        <script>
            (function () {
                const root = document.getElementById('{{ $sliderId }}');
                if (!root) return;

                const track = root.querySelector('.slider-track');
                const total = track.children.length;
                const dots = root.querySelectorAll('[data-dot]');
                const thumbs = root.querySelectorAll('[data-thumb]');
                const counter = root.querySelector('[data-counter]');

                const current = () => Math.round(track.scrollLeft / track.clientWidth);

                function go(index) {
                    if (index < 0) index = total - 1;
                    if (index >= total) index = 0;
                    track.scrollTo({ left: index * track.clientWidth, behavior: 'smooth' });
                }

                function update() {
                    const i = current();
                    dots.forEach((d, k) => d.style.opacity = k === i ? '1' : '.4');
                    thumbs.forEach((t, k) => t.style.outline = k === i ? '2px solid #111' : 'none');
                    if (counter) counter.textContent = (i + 1) + ' / ' + total;
                }

                let ticking = false;
                track.addEventListener('scroll', () => {
                    if (ticking) return;
                    ticking = true;
                    requestAnimationFrame(() => { update(); ticking = false; });
                });

                root.querySelector('[data-prev]').addEventListener('click', () => go(current() - 1));
                root.querySelector('[data-next]').addEventListener('click', () => go(current() + 1));
                dots.forEach((d, k) => d.addEventListener('click', () => go(k)));
                thumbs.forEach((t, k) => t.addEventListener('click', () => go(k)));

                track.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowLeft') { e.preventDefault(); go(current() - 1); }
                    if (e.key === 'ArrowRight') { e.preventDefault(); go(current() + 1); }
                });

                window.addEventListener('resize', () => go(current()));

                update();
            })();
        </script>
    @endif
@endif