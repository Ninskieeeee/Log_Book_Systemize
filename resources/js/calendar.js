import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';

const config = document.querySelector('[data-work-calendar]');
if (config) {
    const { weekdays, overrides } = JSON.parse(config.dataset.workCalendar);
    document.querySelectorAll('input[type=date]').forEach(input => flatpickr(input, {
        static: !!input.closest('dialog'),
        minDate: input.min || undefined, maxDate: input.max || undefined,
        disableMobile: true, allowInput: true, dateFormat: 'Y-m-d',
        onDayCreate(_, __, fp, cell) {
            const date = cell.dateObj;
            const closed = overrides[fp.formatDate(date, 'Y-m-d')] ?? (weekdays.includes(date.getDay() || 7) ? 2 : 0);
            if (closed) {
                cell.classList.add(closed === 2 ? 'closed-date' : 'partial-date');
                cell.title = closed === 2 ? 'Non-working day' : 'Partial closure';
                cell.setAttribute('aria-label', cell.getAttribute('aria-label') + ', ' + cell.title);
            }
        },
    }));
}

export default function calendarChange() {
    return {
        summary: '', busy: false, error: '', affected: 0, token: '', decision: '',
        async submit(form, confirm = false) {
            if (this.busy) return;
            this.busy = true;
            this.error = '';
            const data = new FormData(form);
            this.summary = ['title','date','start_date','end_date'].map(key => data.get(key)).filter(Boolean).join(' · ');
            if (confirm) {
                data.set('confirmation', this.token);
                if (this.decision) data.set('decision', this.decision);
            }
            try {
                const res = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
                const result = await res.json();
                if (!res.ok) throw new Error(result.message || 'Unable to apply changes.');
                if (result.saved) {
                    if (!form.hasAttribute('data-period')) {
                        try { sessionStorage.setItem('calendar-saved', '1'); } catch {}
                    }
                    location.reload();
                    return;
                }
                this.token = result.confirmation;
                this.affected = result.affected;
                this.decision = form.hasAttribute('data-period') ? 'exclude' : '';
                if (!this.$refs.confirm.open) this.$refs.confirm.showModal();
                else this.error = 'The calendar or affected entries changed. Review again.';
            } catch (e) {
                this.$refs.confirm.close();
                this.error = e.message;
                const toast = document.createElement('p');
                toast.dataset.toast = '';
                toast.setAttribute('role', 'alert');
                toast.textContent = this.error;
                (form.closest('dialog') || document.body).append(toast);
                setTimeout(() => toast.remove(), 4000);
            } finally {
                this.busy = false;
            }
        },
    };
}

const downloads = document.querySelector('[data-export-dates]');
if (downloads) {
    const scope = downloads.querySelector('[name=scope]');
    const user = downloads.querySelector('select[name=user_id]');
    const syncRange = () => {
        const selected = scope.value === 'selected' && user?.value ? user.selectedOptions[0] : downloads;
        const { start, end } = selected.dataset;
        const today = downloads.dataset.today;
        for (const input of downloads.querySelectorAll('input[name=from],input[name=to]')) {
            input.min = start;
            input.max = end;
            if (!input._flatpickr) continue;
            input._flatpickr.set({ minDate: start || null, maxDate: end || null });
            input._flatpickr.setDate(input.name === 'from' ? start : (end && end < today ? end : today));
        }
    };
    scope.addEventListener('change', syncRange);
    user?.addEventListener('change', syncRange);
    if (user?.value) queueMicrotask(syncRange);
}
