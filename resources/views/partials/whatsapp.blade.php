{{-- Month picker + "Send report on WhatsApp": opens WhatsApp with the parent's number and a ready-made message; you press Send. --}}
<div x-data="{ period: '{{ $months[0] }}', busy: false, note: null, tone: 'warn',
  async send() {
    this.busy = true; this.note = null;
    const tab = window.open('about:blank', '_blank'); // opened inside the click so pop-up blockers allow it
    try {
      const r = await fetch('/progress/whatsapp', { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ studentId: '{{ $studentId }}', period: this.period }) });
      const d = await r.json();
      if (!r.ok || !d.url) { tab && tab.close(); this.tone = 'error'; this.note = d.error || 'Could not prepare the report.'; return; }
      if (tab) tab.location.href = d.url; else window.location.href = d.url;
      if (d.warning) { this.tone = 'warn'; this.note = d.warning; }
    } catch (e) { tab && tab.close(); this.tone = 'error'; this.note = 'Could not prepare the report.'; }
    finally { this.busy = false; }
  } }" class="{{ !empty($compact) ? 'space-y-2' : 'flex flex-wrap items-center gap-2' }}">
  <div class="flex flex-wrap items-center gap-2">
    <select x-model="period" class="field w-auto min-w-0 flex-1" aria-label="Report month">@foreach ($months as $m)<option value="{{ $m }}">{{ $m }}</option>@endforeach</select>
    <button type="button" @click="send()" :disabled="busy" class="btn btn-wa"><x-icon name="message-circle" /> <span x-text="busy ? 'Preparing…' : 'Send report on WhatsApp'">Send report on WhatsApp</span></button>
  </div>
  <p x-show="note" x-cloak x-text="note" :role="tone === 'error' ? 'alert' : 'status'" :class="tone === 'error' ? 'text-xs text-red-700' : 'text-xs text-amber-800'"></p>
</div>
