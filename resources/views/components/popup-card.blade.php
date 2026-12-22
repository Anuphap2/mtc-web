<section class="popup-card" :class="{ formal: grayscale }">
    <button class="popup-x" type="button" aria-label="ปิดประกาศ" @click="$el.closest('dialog')?.close()">×</button>
    <img x-show="image" :src="image || null" :alt="alt || headline || 'ภาพประกาศ'" :class="{ mono: grayscale }">
    <h2 x-show="headline" x-text="headline"></h2>
    <div x-show="message" class="popup-copy">
        <template x-for="(line,i) in message.split('\n')" :key="i">
            <div x-text="line || ' '" :class="{ college: line.trim() === 'วิทยาลัยเทคนิคแม่สอด' }"></div>
        </template>
    </div>
    <div x-show="footer" class="popup-foot" x-text="footer"></div>
    <div class="popup-actions">
        <button type="button" class="popup-main" @click="$el.closest('dialog')?.close()" x-text="button || 'เข้าสู่เว็บไซต์'"></button>
        @if($preview ?? false)
            <span x-show="link" class="popup-more">ดูรายละเอียด ↗</span>
        @else
            <a x-show="link" class="popup-more" :href="link" target="_blank" rel="noopener">ดูรายละเอียด ↗</a>
        @endif
    </div>
</section>
