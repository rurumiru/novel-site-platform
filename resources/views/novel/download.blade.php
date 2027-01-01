@php
    $dlEnabled = filter_var(\App\Models\Setting::retrieve('downloads_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
    $dlFormats = json_decode(\App\Models\Setting::retrieve('download_formats', '["txt","fb2","epub"]'), true) ?? ['txt','fb2','epub'];
@endphp
@if($dlEnabled && count($dlFormats) > 0 && $publishedCount > 0)
    @php
        $volumes = $chapterGroups->whereNotNull('id');
        $chaptersWithoutVolume = $publishedChapters->whereNull('volume_id');
        $hasVolumes = $volumes->count() > 0;
        $hasNoVol   = $chaptersWithoutVolume->count() > 0;
    @endphp
    <details class="rail-section rail-download"
         x-data="{
            fmt: @js($dlFormats[0] ?? 'epub'),
            scope: 'all',
            selectedVolumes: [],
            novolume: {{ $hasNoVol ? 'true' : 'false' }},
            buildUrl() {
                let base = '{{ url('/novel/' . $novel->id . '/download') }}/' + this.fmt;
                if (this.scope === 'all') return base;
                const params = new URLSearchParams();
                this.selectedVolumes.forEach(v => params.append('volumes[]', v));
                if (this.novolume) params.append('novolume', '1');
                const qs = params.toString();
                return qs ? base + '?' + qs : base;
            }
         }">
        <summary><i class="fa-solid fa-download"></i>Скачать книгу</summary>

        <div style="margin-bottom:12px;">
            <label class="eri-label" style="margin-bottom:6px;">Формат</label>
            <div class="rk-pill-group" style="width:100%;">
                @foreach($dlFormats as $fmt)
                    <button type="button" @click="fmt = '{{ $fmt }}'"
                            x-bind:class="fmt === '{{ $fmt }}' ? 'on' : ''"
                            style="flex:1; text-transform:uppercase; letter-spacing:0.05em;">{{ $fmt }}</button>
                @endforeach
            </div>
        </div>

        @if($hasVolumes)

            <div style="margin-bottom:10px;">
                <label class="eri-label" style="margin-bottom:6px;">Охват</label>
                <div class="rk-pill-group" style="width:100%;">
                    <button type="button" @click="scope='all'" x-bind:class="scope==='all'?'on':''" style="flex:1;">Вся новелла</button>
                    <button type="button" @click="scope='custom'" x-bind:class="scope==='custom'?'on':''" style="flex:1;">Выбрать тома</button>
                </div>
            </div>

            <div x-show="scope === 'custom'" x-cloak style="display:grid; gap:6px; margin-bottom:12px; max-height:200px; overflow-y:auto; padding:8px; border:1px solid var(--border); border-radius:var(--r-sm); background:var(--surface-2);">
                @foreach($volumes as $vol)
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--text-2); cursor:pointer;">
                        <input type="checkbox" x-model="selectedVolumes" value="{{ $vol['id'] }}" style="width:14px; height:14px; cursor:pointer;">
                        <span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $vol['title'] }}</span>
                        <span class="ch-num" style="font-size:11px;">{{ $vol['items']->count() }}</span>
                    </label>
                @endforeach
                @if($hasNoVol)
                    <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--text-2); cursor:pointer; padding-top:6px; border-top:1px solid var(--border);">
                        <input type="checkbox" x-model="novolume" style="width:14px; height:14px; cursor:pointer;">
                        <span style="flex:1;">Главы без тома</span>
                        <span class="ch-num" style="font-size:11px;">{{ $chaptersWithoutVolume->count() }}</span>
                    </label>
                @endif
            </div>
        @endif

        <a x-bind:href="buildUrl()"
           class="eri-btn primary block"
           x-bind:style="(scope === 'custom' && selectedVolumes.length === 0 && !novolume) ? 'opacity:.4; pointer-events:none;' : ''">
            <i class="fa-solid fa-download"></i> Скачать
        </a>
    </details>
@endif
