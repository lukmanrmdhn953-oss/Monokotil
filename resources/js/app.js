const formatRupiah = (cents) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(cents / 100);

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-fetch-shipping]');
    if (!button) return;

    const form = button.closest('form');
    const message = form.querySelector('[data-shipping-message]');
    const list = form.querySelector('[data-shipping-options]');
    const submit = form.querySelector('[data-submit-order]');
    const formData = new FormData(form);
    const addressId = formData.get('address_id');
    const requestBody = addressId
        ? { address_id: addressId }
        : { postal_code: formData.get('postal_code') };

    button.disabled = true;
    button.textContent = 'Meminta tarif…';
    message.textContent = '';
    list.replaceChildren();
    submit.disabled = true;

    try {
        const response = await fetch(form.dataset.shippingRatesUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(requestBody),
        });
        const body = await response.json();
        if (!response.ok) throw new Error(body.message || 'Tarif Biteship tidak tersedia.');

        const subtotal = Number(form.dataset.subtotalCents || 0);
        for (const rate of body.rates) {
            const label = document.createElement('label');
            label.className = 'flex cursor-pointer items-start gap-3 rounded-xl border border-stone-200 p-4 hover:border-emerald-800';
            const input = document.createElement('input');
            input.type = 'radio';
            input.name = 'shipping_service';
            input.value = rate.code;
            input.required = true;
            input.dataset.shippingCostCents = String(rate.cost_cents);
            input.dataset.shippingLabel = `${rate.courier_name} · ${rate.service_name}`;
            input.className = 'mt-1 text-emerald-900 focus:ring-emerald-800';
            const details = document.createElement('span');
            details.className = 'flex-1 text-sm';
            const title = document.createElement('span');
            title.className = 'block font-semibold';
            title.textContent = `${rate.courier_name} · ${rate.service_name}`;
            const description = document.createElement('span');
            description.className = 'mt-1 block text-stone-600';
            description.textContent = [rate.description, rate.duration].filter(Boolean).join(' · ');
            const price = document.createElement('strong');
            price.className = 'text-sm';
            price.textContent = formatRupiah(rate.cost_cents);
            details.append(title, description);
            label.append(input, details, price);
            list.append(label);
        }
        message.textContent = body.rates.length ? 'Tarif resmi Biteship Testing API. Pilih satu layanan untuk melanjutkan.' : 'Tidak ada layanan yang tersedia.';
    } catch (error) {
        message.textContent = error.message || 'Biteship tidak dapat menghitung tarif saat ini.';
    } finally {
        button.disabled = false;
        button.textContent = 'Hitung ulang tarif Biteship';
    }
});

document.addEventListener('change', (event) => {
    if (!event.target.matches('[name="shipping_service"]')) return;

    const form = event.target.form;
    const subtotal = Number(form?.dataset.subtotalCents ?? 0);
    const shipping = Number(event.target.dataset.shippingCostCents ?? 0);
    const shippingOutput = document.querySelector('[data-shipping-cost]');
    const totalOutput = document.querySelector('[data-order-total]');
    const submit = form?.querySelector('[data-submit-order]');

    if (shippingOutput) shippingOutput.textContent = formatRupiah(shipping);
    if (totalOutput) totalOutput.textContent = formatRupiah(subtotal + shipping);
    if (submit) submit.disabled = false;
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[name="address_id"], [name="postal_code"]')) {
        document.querySelector('[data-shipping-options]')?.replaceChildren();
        const submit = document.querySelector('[data-submit-order]');
        if (submit) submit.disabled = true;
        const shippingOutput = document.querySelector('[data-shipping-cost]');
        const totalOutput = document.querySelector('[data-order-total]');
        if (shippingOutput) shippingOutput.textContent = '—';
        if (totalOutput) totalOutput.textContent = '—';
    }
});

document.addEventListener('input', (event) => {
    if (event.target.matches('[name="postal_code"]')) {
        document.querySelector('[data-shipping-options]')?.replaceChildren();
        const submit = document.querySelector('[data-submit-order]');
        if (submit) submit.disabled = true;
        const shippingOutput = document.querySelector('[data-shipping-cost]');
        const totalOutput = document.querySelector('[data-order-total]');
        if (shippingOutput) shippingOutput.textContent = '—';
        if (totalOutput) totalOutput.textContent = '—';
    }
});

document.addEventListener('error', (event) => {
    if (!event.target.matches('img[data-product-image]')) return;

    event.target.hidden = true;
    const fallback = event.target.nextElementSibling;
    if (fallback?.matches('[data-product-image-fallback]')) {
        fallback.hidden = false;
        fallback.classList.remove('hidden');
    }
}, true);
