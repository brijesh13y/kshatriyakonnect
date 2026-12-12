@php($clansByRajvansh = $clans->groupBy('rajvansh'))
<label>Rajvansh <small>राजवंश</small>
    <select name="rajvansh" id="rajvansh-select" @required($required)>
        <option value="">Select / चुनें</option>
        @foreach($clansByRajvansh as $code => $lineageClans)
            @php($lineage = $lineageClans->first())
            <option value="{{ $code }}" @selected(old('rajvansh', $selectedRajvansh) === $code)>{{ $lineage->rajvansh_name }} – {{ $lineage->rajvansh_name_hi }}</option>
        @endforeach
    </select>
</label>
<label>Clan / Surname <small>कुल / उपनाम</small>
    <select name="rajvansh_clan_id" id="rajvansh-clan-select" @required($required)>
        <option value="">Select / चुनें</option>
        @foreach($clansByRajvansh as $code => $lineageClans)
            <optgroup label="{{ $lineageClans->first()->rajvansh_name }} – {{ $lineageClans->first()->rajvansh_name_hi }}">
                @foreach($lineageClans as $clan)
                    <option value="{{ $clan->id }}" data-rajvansh="{{ $code }}" @selected((string) old('rajvansh_clan_id', $selectedClanId) === (string) $clan->id)>
                        {{ $clan->clan_english }} – {{ $clan->clan_hindi }}@if($clan->requires_family_verification) (family-level verification)@endif
                    </option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
</label>
<script>
(() => {
    const lineageSelect = document.getElementById('rajvansh-select');
    const clanSelect = document.getElementById('rajvansh-clan-select');
    if (!lineageSelect || !clanSelect) return;
    const updateClanOptions = () => {
        const selectedLineage = lineageSelect.value;
        clanSelect.querySelectorAll('option[data-rajvansh]').forEach((option) => {
            const available = !selectedLineage || option.dataset.rajvansh === selectedLineage;
            option.hidden = !available;
            option.disabled = !available;
            if (!available && option.selected) clanSelect.value = '';
        });
    };
    clanSelect.addEventListener('change', () => {
        const selectedClan = clanSelect.selectedOptions[0];
        if (selectedClan?.dataset.rajvansh) {
            lineageSelect.value = selectedClan.dataset.rajvansh;
            lineageSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }
        updateClanOptions();
    });
    lineageSelect.addEventListener('change', () => {
        const selectedClan = clanSelect.selectedOptions[0];
        if (selectedClan?.dataset.rajvansh && selectedClan.dataset.rajvansh !== lineageSelect.value) clanSelect.value = '';
        updateClanOptions();
    });
    updateClanOptions();
})();
</script>
