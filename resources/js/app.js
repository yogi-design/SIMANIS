import './bootstrap';
import Alpine from 'alpinejs';

/**
 * INDONESIAN DATE PICKER COMPONENT (DD/MM/YYYY)
 * - Tampilan ramah pengguna Indonesia dengan format dd/mm/yyyy
 * - Auto-masking input saat mengetik
 * - Dropdown kalender bergaya Orchid Dark Theme
 * - Tombol cepat: Hari Ini, Kemarin, Besok, Awal Bulan
 * - Menjaga sinkronisasi input tersembunyi (ISO YYYY-MM-DD) untuk backend compatibility
 */
Alpine.data('indonesianDatePicker', (config = {}) => ({
    open: false,
    isoDate: '',
    displayDate: '',
    viewYear: new Date().getFullYear(),
    viewMonth: new Date().getMonth(),
    monthNames: [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ],
    dayNames: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],

    init() {
        const initialVal = config.value || '';
        if (initialVal) {
            this.setDateFromRaw(initialVal);
        }
    },

    setDateFromRaw(val) {
        if (!val) {
            this.isoDate = '';
            this.displayDate = '';
            return;
        }
        if (/^\d{4}-\d{2}-\d{2}$/.test(val)) {
            const [y, m, d] = val.split('-');
            this.isoDate = val;
            this.displayDate = `${d.padStart(2, '0')}/${m.padStart(2, '0')}/${y}`;
            this.viewYear = parseInt(y, 10);
            this.viewMonth = parseInt(m, 10) - 1;
        } else if (/^\d{2}\/\d{2}\/\d{4}$/.test(val)) {
            const [d, m, y] = val.split('/');
            this.displayDate = val;
            this.isoDate = `${y}-${m.padStart(2, '0')}-${d.padStart(2, '0')}`;
            this.viewYear = parseInt(y, 10);
            this.viewMonth = parseInt(m, 10) - 1;
        } else {
            const parsed = new Date(val);
            if (!isNaN(parsed.getTime())) {
                const y = parsed.getFullYear();
                const m = String(parsed.getMonth() + 1).padStart(2, '0');
                const d = String(parsed.getDate()).padStart(2, '0');
                this.isoDate = `${y}-${m}-${d}`;
                this.displayDate = `${d}/${m}/${y}`;
                this.viewYear = y;
                this.viewMonth = parsed.getMonth();
            }
        }
    },

    onInput(event) {
        let val = event.target.value.replace(/\D/g, '');
        if (val.length > 8) val = val.substring(0, 8);
        
        let formatted = '';
        if (val.length > 0) {
            formatted = val.substring(0, 2);
            if (val.length >= 3) {
                formatted += '/' + val.substring(2, 4);
            }
            if (val.length >= 5) {
                formatted += '/' + val.substring(4, 8);
            }
        }
        this.displayDate = formatted;

        if (val.length === 8) {
            const d = parseInt(val.substring(0, 2), 10);
            const m = parseInt(val.substring(2, 4), 10);
            const y = parseInt(val.substring(4, 8), 10);
            if (m >= 1 && m <= 12 && d >= 1 && d <= 31 && y >= 1900 && y <= 2100) {
                const sMonth = String(m).padStart(2, '0');
                const sDay = String(d).padStart(2, '0');
                this.isoDate = `${y}-${sMonth}-${sDay}`;
                this.viewYear = y;
                this.viewMonth = m - 1;
                this.notifyChange();
            }
        } else if (val.length === 0) {
            this.isoDate = '';
            this.notifyChange();
        }
    },

    notifyChange() {
        this.$nextTick(() => {
            this.$dispatch('date-changed', { isoDate: this.isoDate });
            const hidden = this.$el?.querySelector('input[type="hidden"]');
            if (hidden) {
                hidden.dispatchEvent(new Event('input', { bubbles: true }));
                hidden.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    },

    selectDate(year, month, day) {
        const sMonth = String(month + 1).padStart(2, '0');
        const sDay = String(day).padStart(2, '0');
        this.isoDate = `${year}-${sMonth}-${sDay}`;
        this.displayDate = `${sDay}/${sMonth}/${year}`;
        this.open = false;
        this.notifyChange();
    },

    prevMonth() {
        if (this.viewMonth === 0) {
            this.viewMonth = 11;
            this.viewYear--;
        } else {
            this.viewMonth--;
        }
    },

    nextMonth() {
        if (this.viewMonth === 11) {
            this.viewMonth = 0;
            this.viewYear++;
        } else {
            this.viewMonth++;
        }
    },

    setToday() {
        const now = new Date();
        this.selectDate(now.getFullYear(), now.getMonth(), now.getDate());
    },

    setYesterday() {
        const d = new Date();
        d.setDate(d.getDate() - 1);
        this.selectDate(d.getFullYear(), d.getMonth(), d.getDate());
    },

    setTomorrow() {
        const d = new Date();
        d.setDate(d.getDate() + 1);
        this.selectDate(d.getFullYear(), d.getMonth(), d.getDate());
    },

    setStartOfMonth() {
        const now = new Date();
        this.selectDate(now.getFullYear(), now.getMonth(), 1);
    },

    clearDate() {
        this.isoDate = '';
        this.displayDate = '';
        this.open = false;
        this.notifyChange();
    },

    get daysInMonth() {
        const total = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
        const startDay = new Date(this.viewYear, this.viewMonth, 1).getDay();
        
        const days = [];
        for (let i = 0; i < startDay; i++) {
            days.push({ day: null, isCurrentMonth: false });
        }
        
        const today = new Date();
        const isCurrentYear = today.getFullYear() === this.viewYear;
        const isCurrentMonth = today.getMonth() === this.viewMonth;
        const todayDate = today.getDate();

        for (let d = 1; d <= total; d++) {
            const sMonth = String(this.viewMonth + 1).padStart(2, '0');
            const sDay = String(d).padStart(2, '0');
            const dateStr = `${this.viewYear}-${sMonth}-${sDay}`;
            days.push({
                day: d,
                isCurrentMonth: true,
                isToday: isCurrentYear && isCurrentMonth && d === todayDate,
                isSelected: this.isoDate === dateStr,
                dateStr: dateStr
            });
        }
        return days;
    }
}));

/**
 * THEME SELECTOR: Dark / Light / Kansei / Mengikuti Sistem
 */
Alpine.data('themeSelector', () => ({
    open: false,
    currentTheme: localStorage.getItem('simanis_theme') || 'system',
    resolvedDark: false,

    init() {
        this.applyTheme(this.currentTheme);

        // Listen for system color-scheme changes
        const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        mediaQuery.addEventListener('change', () => {
            if (this.currentTheme === 'system') {
                this.applyTheme('system');
            }
        });
    },

    setTheme(mode) {
        this.currentTheme = mode;
        localStorage.setItem('simanis_theme', mode);
        this.applyTheme(mode);
        this.open = false;
    },

    applyTheme(mode) {
        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        
        document.documentElement.classList.remove('dark', 'light', 'theme-kansei');

        if (mode === 'kansei') {
            document.documentElement.classList.add('light', 'theme-kansei');
            document.documentElement.setAttribute('data-theme', 'kansei');
            this.resolvedDark = false;
        } else if (mode === 'dark' || (mode === 'system' && systemPrefersDark)) {
            document.documentElement.classList.add('dark');
            document.documentElement.setAttribute('data-theme', 'dark');
            this.resolvedDark = true;
        } else {
            document.documentElement.classList.add('light');
            document.documentElement.setAttribute('data-theme', 'light');
            this.resolvedDark = false;
        }
    }
}));

window.Alpine = Alpine;
Alpine.start();

