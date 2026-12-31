(function () {
    'use strict';
    const num = (el) => parseFloat(el?.value) || 0;
    const fmt = (v) => v.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const $ = (s, root = document) => root.querySelector(s);
    const $$ = (s, root = document) => Array.from(root.querySelectorAll(s));

    $$('[data-toggle-sidebar]').forEach((b) => b.addEventListener('click', () => $('.sidebar').classList.toggle('open')));

    // Confirmation for destructive forms, and protection against double submission.
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (form.dataset.confirm && !confirm(form.dataset.confirm)) return e.preventDefault();
        if (form.method.toLowerCase() === 'post') {
            if (form.dataset.sent) return e.preventDefault();
            form.dataset.sent = '1';
        }
    });
    window.addEventListener('pageshow', () => $$('form[data-sent]').forEach((f) => delete f.dataset.sent));

    function recalc(form) {
        const totals = {};
        $$('[data-lines]', form).forEach((body) => {
            const sum = { qty: 0, weight: 0, amount: 0 };
            $$('tr', body).forEach((row) => {
                const qty = $('[data-f=qty]', row);
                const weight = (qty ? num(qty) : 1) * num($('[data-f=weight]', row));
                const amount = weight * num($('[data-f=rate]', row));
                sum.qty += num(qty); sum.weight += weight; sum.amount += amount;
                const w = $('[data-out=weight]', row), a = $('[data-out=amount]', row);
                if (w) w.textContent = fmt(weight);
                if (a) a.textContent = fmt(amount);
            });
            const table = body.closest('table');
            for (const key in sum) {
                const cell = $(`[data-total=${key}]`, table);
                if (cell) cell.textContent = key === 'qty' ? sum[key] : fmt(sum[key]);
            }
            totals[body.dataset.lines] = sum;
        });

        const value = (name) => num(form.elements[name]);
        const show = (name, v) => $$(`[data-calc=${name}]`, form).forEach((el) => (el.textContent = fmt(v)));
        if (totals.items) show('total', totals.items.amount - value('discount') + value('other_charges'));
        if (totals.dispatch) {
            show('bag_weight', value('total_quantity') * value('weight_per_bag'));
            show('booking', value('total_quantity') * value('booking_cost_per_bag'));
            show('booking_rate', value('booking_cost_per_bag'));
            $$('[data-calc-count=bags]', form).forEach((el) => (el.textContent = value('total_quantity')));
        }
        if (totals.bill) {
            const gross = totals.bill.amount, commission = gross * value('commission_percent') / 100;
            const rows = $$('[data-lines=bill] tr', form).length;
            show('gross', gross); show('commission', commission);
            show('net', rows ? gross - commission - value('other_deductions') : 0);
        }
    }

    $$('form[data-calculate]').forEach((form) => {
        form.addEventListener('input', () => recalc(form));
        form.addEventListener('change', (e) => {
            // Prefill the day's rate when a fish is chosen.
            const select = e.target.closest('[data-fish]');
            if (select && form.dataset.rates) {
                const rate = $('[data-f=rate]', select.closest('tr'));
                const day = JSON.parse(form.dataset.rates)[select.value];
                if (rate && day && !rate.value) rate.value = day[form.dataset.rateKind] || '';
            }
            recalc(form);
        });
        form.addEventListener('click', (e) => {
            const add = e.target.closest('[data-add]');
            if (add) {
                const body = $(`[data-lines=${add.dataset.add}]`, form);
                const template = $(`template[data-template=${add.dataset.add}]`, form);
                body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', body.dataset.next++));
                recalc(form);
            }
            const remove = e.target.closest('[data-remove]');
            if (remove) {
                const body = remove.closest('[data-lines]');
                if (body.children.length > Number(body.dataset.min || 0)) remove.closest('tr').remove();
                recalc(form);
            }
        });
        recalc(form);
    });
})();
