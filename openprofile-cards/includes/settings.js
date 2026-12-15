(function () {
    'use strict';
    const form = document.getElementById('opcs-options');
    const card = document.querySelector('#opcs-demo .opcards-card');
    const lookup = document.getElementById('opcs-lookup');
    if (!form || !card) return;
    const fields = {photo:'photo',role:'role',location:'location',bio:'bio',links:'links',profileLink:'view',vcard:'save'};
    function choices() {
        const options = {theme:document.getElementById('opcs-theme').value};
        for (const [key,selector] of Object.entries(fields)) {
            const on = form.elements['opcards_settings[' + key + ']'].checked;
            options[key] = on;
            card.querySelector('.opcards-' + selector).hidden = !on;
        }
        card.className = 'opcards-card opcards-' + options.theme;
        card.querySelector('.opcards-actions').hidden = !options.profileLink && !options.vcard;
        return options;
    }
    form.addEventListener('change', choices);
    choices();
    if (!lookup) return;
    lookup.addEventListener('submit', event => {
        event.preventDefault();
        const target = document.getElementById('opcs-result');
        const submit = lookup.querySelector('button');
        const input = document.getElementById('opcs-check').value.trim();
        submit.disabled = true;
        target.textContent = '…';
        wp.apiFetch({path:'/openprofile-cards/v1/preview',method:'POST',
            data:{input,refresh:true,options:choices()}}).then(result => {
            target.innerHTML = result.html;
            const paragraph = document.createElement('p');
            const code = document.createElement('code');
            code.textContent = '[openprofile profile="' + result.source + '"]';
            paragraph.appendChild(code);
            target.appendChild(paragraph);
        }).catch(err => { target.textContent = err.message || 'OpenProfile'; })
          .finally(() => { submit.disabled = false; });
    });
})();
