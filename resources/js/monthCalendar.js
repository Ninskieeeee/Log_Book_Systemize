const iso = date => date.toISOString().slice(0,10);
const format = (date, options) => date.toLocaleDateString('en-US', { ...options, timeZone:'UTC' });

export default function monthCalendar(today, { weekdays, overrides }, events) {
    return {
        today, selected: today, month: today.slice(0,7)+'-01',
        get heading() { return format(new Date(this.month), { month:'long', year:'numeric' }); },
        move(step) {
            const start = new Date(this.month);
            start.setUTCMonth(start.getUTCMonth()+step);
            this.month = iso(start);
        },
        get days() {
            const days = [];
            const date = new Date(this.month);
            while (iso(date).startsWith(this.month.slice(0,7))) {
                const key = iso(date);
                const weekday = date.getUTCDay() || 7;
                const closed = overrides[key] ?? (weekdays.includes(weekday) ? 2 : 0);
                days.push({key, weekday, closed, number:date.getUTCDate(), titles:events[key] || [],
                    label:format(date,{dateStyle:'long'})+', '+['Working day','Half day','Non-working day'][closed]});
                date.setUTCDate(date.getUTCDate()+1);
            }
            return days;
        },
        get day() { return this.days.find(d=>d.key===this.selected) || this.days[0]; },
        choose() {
            this.$refs.dayDialog.close();
            const editor = document.querySelector('[data-adjustment] dialog');
            if (editor) {
                editor.showModal();
                editor.querySelector('[name=date]')._flatpickr.setDate(this.selected,true);
            } else {
                const input = document.querySelector(this.day.closed ? '[name=open_date]' : '[name=close_date]');
                input.value = this.selected;
                input.scrollIntoView({block:'center'});
                input.focus({preventScroll:true});
            }
        }
    };
}
