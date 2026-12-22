<section class="popup-card" x-data="{ failed: false }"
         x-init="$watch('image', () => failed = false)"
         :class="{ formal: grayscale, illustrated: image && !failed, 'poster-only': !headline && !message && !footer }">
    <button type="button" class="popup-x" aria-label="ปิดประกาศ" @click="$el.closest('dialog')?.close()">
        <svg width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M6 6l12 12M18 6 6 18"/>
        </svg>
    </button>
    <div class="popup-scroll" tabindex="0" aria-label="เนื้อหาประกาศ">
        <div class="popup-art" x-show="image && !failed">
            <img :src="image || null" :alt="alt || headline || 'ภาพประกาศ'"
                 x-init="$nextTick(() => { if (image && $el.complete && !$el.naturalWidth) failed = true })" x-on:error="failed = true" x-on:load="failed = false"
                 @if(!($preview ?? false) && !empty($popup['image'])) src="{{ $popup['image'] }}" fetchpriority="high" @endif>
        </div>
        <div class="popup-body" x-show="headline || message || footer || failed">
            <div class="popup-brand">
                <img src="{{ asset('images/logo.webp') }}" alt="" width="36" height="36">
                วิทยาลัยเทคนิคแม่สอด
            </div>
            <h2 x-show="headline" x-text="headline"></h2>
            <p x-show="failed && !headline && !message" x-text="alt || 'ไม่สามารถแสดงภาพประกาศได้'"></p>
            <div x-show="message" class="popup-copy">
                <template x-for="(line,i) in message.split('\n')" :key="i">
                    <div x-text="line || ' '" :class="{ college: line.trim() === 'วิทยาลัยเทคนิคแม่สอด' }"></div>
                </template>
            </div>
            <div x-show="footer" class="popup-foot" x-text="footer"></div>
        </div>
    </div>
    <div class="popup-actions">
        @if($preview ?? false)
            <span x-show="link" class="popup-more">ดูรายละเอียด ↗</span>
        @else
            <a x-show="link" class="popup-more" :href="link" target="_blank" rel="noopener">ดูรายละเอียด ↗</a>
        @endif
        <button type="button" class="popup-main" @click="$el.closest('dialog')?.close()" x-text="button || 'เข้าสู่เว็บไซต์'"></button>
    </div>
</section>
