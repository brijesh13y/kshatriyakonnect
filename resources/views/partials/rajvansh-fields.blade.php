<label>Clan / Surname <small>कुल / उपनाम</small>
    <select name="clan_english" id="rajvansh-clan-select" @required($required)>
        <option value="">Select / चुनें</option>
        @foreach($clans as $clan)
            <option value="{{ $clan->clan_english }}"
                data-clan-id="{{ $clan->id }}"
                data-rajvansh="{{ $clan->rajvansh }}"
                @selected(old('clan_english', $selectedClanEnglish) === $clan->clan_english)>
                {{ $clan->clan_english }} – {{ $clan->clan_hindi }}@if($clan->requires_family_verification) (family-level verification)@endif
            </option>
        @endforeach
    </select>
</label>
<label>Rajvansh <small>राजवंश</small>
    <select name="rajvansh" id="rajvansh-select" @required($required) disabled>
        <option value="">Select a clan first / पहले कुल चुनें</option>
        @foreach($rajvanshGroups as $lineage)
            <option value="{{ $lineage->rajvansh }}" data-rajvansh
                @selected(old('rajvansh', $selectedRajvansh) === $lineage->rajvansh)>
                {{ $lineage->rajvansh_name }} – {{ $lineage->rajvansh_name_hi }}
            </option>
        @endforeach
    </select>
</label>
<input type="hidden" name="rajvansh_clan_id" id="rajvansh-clan-id"
       value="{{ old('rajvansh_clan_id', $selectedClanId) }}">
<script>
(() => {
    const clanSelect = document.getElementById('rajvansh-clan-select');
    const lineageSelect = document.getElementById('rajvansh-select');
    const clanIdInput = document.getElementById('rajvansh-clan-id');
    if (!clanSelect || !lineageSelect || !clanIdInput) return;

    const lineageOptions = Array.from(lineageSelect.options).filter((option) => option.hasAttribute('data-rajvansh'));
    const updateMapping = () => {
        const selectedClan = clanSelect.selectedOptions[0];
        const code = selectedClan?.dataset.rajvansh;
        const clanId = selectedClan?.dataset.clanId;

        lineageOptions.forEach((option) => {
            const matches = Boolean(code) && option.value === code;
            option.hidden = Boolean(code) && !matches;
            option.disabled = !matches;
        });

        lineageSelect.disabled = !code;
        lineageSelect.value = code || '';
        clanIdInput.value = code ? clanId : '';
    };

    clanSelect.addEventListener('change', updateMapping);
    updateMapping();
})();
</script>
