document.addEventListener('submit', (event) => {
    const { confirm: question } = event.target.dataset;

    if (question && !window.confirm(question)) {
        event.preventDefault();
        return;
    }

    // Stops a double tap from sending an order or message twice.
    if (event.target.matches('[data-once]')) {
        const button = event.target.querySelector('[type="submit"]');
        button.disabled = true;
        button.textContent = button.dataset.busy ?? 'Please wait';
    }
});

// The Back button can restore a page whose submit button is still switched off.
window.addEventListener('pageshow', (event) => {
    if (event.persisted && document.querySelector('[data-once] [type="submit"]:disabled')) {
        window.location.reload();
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('[data-submit-on-change]')) {
        event.target.form.requestSubmit();
    }

    if (event.target.name === 'payment_method') {
        showPaymentAccounts();
    }
});

function showPaymentAccounts() {
    const accounts = document.querySelector('[data-payment-accounts]');

    if (accounts) {
        accounts.hidden = document.querySelector('[name="payment_method"]:checked')?.value !== 'online_payment';
    }
}

showPaymentAccounts();

// After a failed submit, start people at the first field to fix.
document.querySelector('[aria-invalid="true"]')?.focus();

const region = document.querySelector('[data-townships-url]');

if (region) {
    const township = document.getElementById(region.dataset.townshipField);
    const summary = document.querySelector('[data-summary]');
    const money = (amount) => `MMK ${Math.round(amount).toLocaleString('en-US')}`;

    const showDelivery = () => {
        if (!summary) {
            return;
        }

        const option = township.selectedOptions[0];
        const fee = option?.value ? option.dataset.fee : undefined;
        const subtotal = Number(summary.dataset.subtotal);

        // An empty fee means the shop has not set one for this township yet.
        summary.querySelector('[data-delivery]').textContent =
            fee === undefined ? 'Choose a township' : fee === '' ? 'To be confirmed' : money(Number(fee));
        const total = money(subtotal + Number(fee || 0));
        summary.querySelector('[data-total]').textContent = total;

        const transfer = document.querySelector('[data-transfer]');

        if (transfer) {
            transfer.textContent =
                fee === undefined
                    ? 'the total (choose a township first)'
                    : fee === ''
                      ? `${total} (we will contact you about delivery)`
                      : total;
        }
    };

    const load = async (selected) => {
        township.replaceChildren(new Option(region.value ? 'Choose a township' : 'Choose a state or region first', ''));
        township.disabled = true;
        showDelivery();

        if (!region.value) {
            return;
        }

        const requested = region.value;

        try {
            const response = await fetch(`${region.dataset.townshipsUrl}?state_region_id=${encodeURIComponent(requested)}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                throw new Error(response.statusText);
            }

            const townships = await response.json();

            if (region.value !== requested) {
                return;
            }

            townships.forEach(({ id, name, delivery_fees: fee }) => {
                const option = new Option(name, id, false, String(id) === String(selected));
                option.dataset.fee = fee ?? '';
                township.add(option);
            });
            township.disabled = false;
        } catch {
            township.replaceChildren(new Option('Could not load townships. Choose the region again.', ''));
        }

        showDelivery();
    };

    region.addEventListener('change', () => load());
    township.addEventListener('change', showDelivery);
    load(region.dataset.township);
}
