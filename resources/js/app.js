import Alpine from 'alpinejs';
import QRCode from 'qrcode';
import { Html5Qrcode } from 'html5-qrcode';

window.Alpine = Alpine;
window.QRCode = QRCode;

/**
 * Komponen Alpine.js untuk merender QR Code SVG secara offline dan tajam.
 */
Alpine.data('qrCodeSvg', (text = '', width = 200) => ({
    svgHtml: '',
    error: false,
    async init() {
        if (!text) {
            this.error = true;
            return;
        }
        try {
            this.svgHtml = await QRCode.toString(String(text), {
                type: 'svg',
                width,
                margin: 1,
                color: {
                    dark: '#0f172a',
                    light: '#ffffff',
                },
            });
        } catch {
            this.error = true;
        }
    },
}));

/**
 * Helper global untuk memasangkan foto Before & After berdasarkan checklist pekerjaan.
 */
window.buildChecklistEvidencePairs = (task, defaultPrefix = 'Perbandingan', checklistId = undefined) => {
    let before = task?.before_evidences || [];
    let after = task?.after_evidences || [];

    if (checklistId !== undefined) {
        if (checklistId === null) {
            before = before.filter(e => !e.task_checklist_id);
            after = after.filter(e => !e.task_checklist_id);
        } else {
            const targetId = Number(checklistId);
            before = before.filter(e => Number(e.task_checklist_id) === targetId);
            after = after.filter(e => Number(e.task_checklist_id) === targetId);
        }
    }

    const groups = new Map();
    const checklistOrder = (task?.checklists || []).map(c => Number(c.id));

    const pushToGroup = (side, ev) => {
        const key = ev.task_checklist_id ? Number(ev.task_checklist_id) : 'general';
        if (!groups.has(key)) {
            groups.set(key, {
                checklistId: ev.task_checklist_id ? Number(ev.task_checklist_id) : null,
                checklistLabel: ev.checklist_label || null,
                before: [],
                after: [],
            });
        }
        const g = groups.get(key);
        if (!g.checklistLabel && ev.checklist_label) {
            g.checklistLabel = ev.checklist_label;
        }
        g[side].push(ev);
    };

    before.forEach(ev => pushToGroup('before', ev));
    after.forEach(ev => pushToGroup('after', ev));

    const orderedKeys = [
        ...checklistOrder.filter(id => groups.has(id)),
        ...[...groups.keys()].filter(k => k !== 'general' && !checklistOrder.includes(k)),
        ...(groups.has('general') ? ['general'] : []),
    ];

    const pairs = [];
    let globalIndex = 0;

    for (const key of orderedKeys) {
        const g = groups.get(key);
        const count = Math.max(g.before.length, g.after.length);
        for (let i = 0; i < count; i++) {
            globalIndex++;
            let label = `${defaultPrefix} #${globalIndex}`;
            if (g.checklistLabel) {
                label = count > 1 ? `${g.checklistLabel} (#${i + 1})` : g.checklistLabel;
            }
            pairs.push({
                index: globalIndex,
                label,
                checklist_label: g.checklistLabel,
                before: g.before[i] || null,
                after: g.after[i] || null,
            });
        }
    }

    return pairs;
};

/**
 * Helper global untuk memanggil notifikasi toast dari mana saja.
 */
window.notifyToast = (message, type = 'success', title = null) => {
    window.dispatchEvent(new CustomEvent('notify', {
        detail: { message, type, title }
    }));
};

/**
 * Helper fetch dengan CSRF token Laravel dan handling JSON standar.
 */
window.apiFetch = async (url, options = {}) => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;
    const headers = {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        ...(options.body && !isFormData ? { 'Content-Type': 'application/json' } : {}),
        ...(options.headers || {}),
    };

    const response = await fetch(url, {
        ...options,
        headers,
    });

    let data = {};
    try {
        data = await response.json();
    } catch {
        data = {};
    }

    return { ok: response.ok, status: response.status, data };
};

/**
 * Komponen Alpine.js untuk Dashboard Live Monitoring & Countdown Timer.
 */
Alpine.data('dashboardBoard', (initialPayload = null) => ({
    payload: initialPayload || {
        server_now: new Date().toISOString(),
        date: new Date().toISOString().slice(0, 10),
        kpi: {
            total_active_manpower: 0,
            busy_manpower: 0,
            idle_manpower: 0,
            off_manpower: 0,
            tasks_pending: 0,
            tasks_in_progress: 0,
            tasks_completed_today: 0,
            tasks_overdue: 0,
        },
        manpowers: [],
    },
    clockOffsetMs: 0,
    nowMs: Date.now(),
    lastSyncedAt: '',
    isLoading: false,
    isSyncingSchedules: false,
    actionLoadingId: null,

    // Filter & Search state
    search: '',
    statusFilter: 'all', // all | busy | idle | overdue | off
    divisionFilter: 'all',
    locationFilter: 'all',
    showWorkloadChart: true,

    // Modal Ad-Hoc Quick Assign
    adhocModalOpen: false,
    adhocSubmitting: false,
    adhocErrors: {},
    adhocForm: {
        manpower_id: '',
        location_id: '',
        asset_id: '',
        title: '',
        description: '',
        estimated_minutes: 30,
        scheduled_date: '',
        auto_start: true,
        checklists: [],
    },

    // Modal Complete Task
    completeModalOpen: false,
    completeSubmitting: false,
    completeTaskTarget: null,
    completeNotes: '',

    // Modal Cancel Task
    cancelModalOpen: false,
    cancelSubmitting: false,
    cancelTaskTarget: null,
    cancelNotes: '',

    _tickTimer: null,
    _pollTimer: null,

    init() {
        if (this.payload?.server_now) {
            this.syncClock(this.payload.server_now);
        }
        this.adhocForm.scheduled_date = this.payload?.date || new Date().toISOString().slice(0, 10);

        // Jika payload awal belum ada dari server, langsung ambil via AJAX
        if (!initialPayload) {
            this.fetchSummary(true);
        }

        // Tick setiap 1 detik untuk live countdown semua kartu
        this._tickTimer = setInterval(() => {
            this.nowMs = Date.now();
        }, 1000);

        // Auto-polling setiap 20 detik agar data sinkron antar perangkat
        this._pollTimer = setInterval(() => {
            this.fetchSummary(true);
        }, 20000);
    },

    destroy() {
        if (this._tickTimer) clearInterval(this._tickTimer);
        if (this._pollTimer) clearInterval(this._pollTimer);
    },

    syncClock(serverNowIso) {
        const parsed = Date.parse(serverNowIso);
        if (!Number.isNaN(parsed)) {
            this.clockOffsetMs = Date.now() - parsed;
        }
        this.lastSyncedAt = new Date().toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        });
    },

    async fetchSummary(silent = false) {
        if (!silent) this.isLoading = true;
        try {
            const { ok, data } = await window.apiFetch('/ajax/dashboard/summary');
            if (ok && data) {
                this.payload = data;
                if (data.server_now) {
                    this.syncClock(data.server_now);
                }
            } else if (!silent) {
                window.notifyToast('Gagal memuat pembaruan data dashboard.', 'error');
            }
        } catch {
            if (!silent) {
                window.notifyToast('Koneksi terputus saat memuat dashboard.', 'error');
            }
        } finally {
            this.isLoading = false;
        }
    },

    get divisions() {
        const list = (this.payload?.manpowers || [])
            .map(m => m.division)
            .filter(Boolean);
        return [...new Set(list)].sort();
    },

    getCountdownInfo(task) {
        if (!task || !task.target_finish_at) {
            return {
                diffSeconds: 0,
                formatted: '00:00:00',
                state: 'normal', // normal | warning | overdue
                targetTimeLabel: '-',
            };
        }

        const targetMs = Date.parse(task.target_finish_at);
        const serverNowEstimated = this.nowMs - this.clockOffsetMs;
        const diffSeconds = Math.floor((targetMs - serverNowEstimated) / 1000);

        const absSeconds = Math.abs(diffSeconds);
        const hours = Math.floor(absSeconds / 3600);
        const minutes = Math.floor((absSeconds % 3600) / 60);
        const seconds = absSeconds % 60;
        const pad = (n) => String(n).padStart(2, '0');
        const formattedBase = `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;

        let state = 'normal';
        if (diffSeconds < 0) {
            state = 'overdue';
        } else if (diffSeconds <= 300) {
            state = 'warning';
        }

        const targetTimeLabel = new Date(targetMs).toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Asia/Jakarta',
        });

        return {
            diffSeconds,
            formatted: diffSeconds < 0 ? `+${formattedBase}` : formattedBase,
            state,
            targetTimeLabel,
        };
    },

    getManpowerVisualStatus(mp) {
        if (!mp.active_task) {
            if (mp.today_leave) {
                return 'off';
            }
            return 'idle';
        }
        const info = this.getCountdownInfo(mp.active_task);
        if (info.state === 'overdue') return 'overdue';
        if (info.state === 'warning') return 'warning';
        return 'busy';
    },

    getLeaveLabel(type) {
        switch (String(type || '').toLowerCase()) {
            case 'cuti': return 'CUTI';
            case 'izin': return 'IZIN';
            case 'sakit': return 'SAKIT';
            case 'off': return 'LIBUR / OFF';
            default: return String(type || 'OFF').toUpperCase();
        }
    },

    getLeaveBadgeClasses(type) {
        switch (String(type || '').toLowerCase()) {
            case 'sakit':
                return 'bg-rose-50 text-rose-700 ring-rose-200';
            case 'cuti':
                return 'bg-amber-50 text-amber-800 ring-amber-200';
            case 'izin':
                return 'bg-sky-50 text-sky-700 ring-sky-200';
            case 'off':
            default:
                return 'bg-slate-100 text-slate-700 ring-slate-300';
        }
    },

    getLeaveBoxClasses(type) {
        switch (String(type || '').toLowerCase()) {
            case 'sakit':
                return 'border-rose-200 bg-rose-50/70 text-rose-900';
            case 'cuti':
                return 'border-amber-200 bg-amber-50/70 text-amber-900';
            case 'izin':
                return 'border-sky-200 bg-sky-50/70 text-sky-900';
            case 'off':
            default:
                return 'border-slate-200 bg-slate-100/80 text-slate-800';
        }
    },

    get selectedAdhocManpower() {
        if (!this.adhocForm.manpower_id) return null;
        return (this.payload?.manpowers || []).find(
            m => String(m.id) === String(this.adhocForm.manpower_id)
        ) || null;
    },

    get realtimeOverdueCount() {
        return (this.payload?.manpowers || []).filter(mp => this.getManpowerVisualStatus(mp) === 'overdue').length;
    },

    get filteredManpowers() {
        const list = this.payload?.manpowers || [];
        const q = this.search.trim().toLowerCase();

        return list.filter(mp => {
            // Filter divisi
            if (this.divisionFilter !== 'all' && mp.division !== this.divisionFilter) {
                return false;
            }

            // Filter lokasi tugas (aktif atau pending)
            if (this.locationFilter !== 'all') {
                const targetLocId = String(this.locationFilter);
                const activeMatch = mp.active_task && String(mp.active_task.location_id || '') === targetLocId;
                const pendingMatch = (mp.pending_tasks || []).some(t => String(t.location_id || '') === targetLocId);
                if (!activeMatch && !pendingMatch) {
                    return false;
                }
            }

            // Filter status
            const visualStatus = this.getManpowerVisualStatus(mp);
            if (this.statusFilter === 'idle' && visualStatus !== 'idle') return false;
            if (this.statusFilter === 'busy' && !['busy', 'warning', 'overdue'].includes(visualStatus)) return false;
            if (this.statusFilter === 'overdue' && visualStatus !== 'overdue') return false;
            if (this.statusFilter === 'off' && !mp.today_leave) return false;

            // Filter pencarian teks
            if (q) {
                const haystacks = [
                    mp.name,
                    mp.code,
                    mp.division,
                    mp.active_task?.title,
                    mp.active_task?.location_name,
                    ...(mp.pending_tasks || []).map(t => t.title),
                    ...(mp.pending_tasks || []).map(t => t.location_name),
                ].filter(Boolean).map(s => s.toLowerCase());

                if (!haystacks.some(h => h.includes(q))) {
                    return false;
                }
            }

            return true;
        });
    },

    getInitials(name) {
        if (!name) return 'GA';
        const parts = name.trim().split(/\s+/);
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    },

    formatDateDayLabel(dateStr) {
        if (!dateStr) return '-';
        const parsed = new Date(`${String(dateStr).slice(0, 10)}T00:00:00`);
        if (Number.isNaN(parsed.getTime())) return dateStr;
        return parsed.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    },

    getWorkloadBarSegments(mp) {
        const capacity = Math.max(1, Number(mp?.workload?.capacity_minutes || 480));
        const active = Number(mp?.workload?.active_minutes || 0);
        const pending = Number(mp?.workload?.pending_minutes || 0);
        const completed = Number(mp?.workload?.completed_minutes || 0);
        const total = active + pending + completed;
        const scale = total > capacity ? (100 / total) : (100 / capacity);

        return {
            active: Math.round(active * scale * 10) / 10,
            pending: Math.round(pending * scale * 10) / 10,
            completed: Math.round(completed * scale * 10) / 10,
        };
    },

    setStatusFilter(status) {
        this.statusFilter = this.statusFilter === status && status !== 'all' ? 'all' : status;
    },

    // --- Aksi Tugas ---

    async startTask(taskId) {
        this.actionLoadingId = taskId;
        try {
            const { ok, status, data } = await window.apiFetch(`/ajax/tasks/${taskId}/start`, {
                method: 'POST',
            });
            if (ok) {
                window.notifyToast(data.message || 'Tugas berhasil dimulai.', 'success');
                await this.fetchSummary(true);
            } else if (status === 409) {
                window.notifyToast(data.message || 'Manpower masih memiliki tugas yang sedang berjalan.', 'warning', 'Konflik Tugas Aktif');
            } else {
                window.notifyToast(data.message || 'Gagal memulai tugas.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat memulai tugas.', 'error');
        } finally {
            this.actionLoadingId = null;
        }
    },

    openCompleteModal(task, manpowerName = '') {
        this.completeTaskTarget = { ...task, manpowerName };
        this.completeNotes = '';
        this.completeModalOpen = true;
    },

    async submitCompleteTask() {
        if (!this.completeTaskTarget) return;
        this.completeSubmitting = true;
        try {
            const { ok, data } = await window.apiFetch(`/ajax/tasks/${this.completeTaskTarget.id}/complete`, {
                method: 'POST',
                body: JSON.stringify({ notes: this.completeNotes }),
            });
            if (ok) {
                window.notifyToast(data.message || 'Tugas ditandai selesai.', 'success');
                this.completeModalOpen = false;
                this.completeTaskTarget = null;
                await this.fetchSummary(true);
            } else {
                window.notifyToast(data.message || 'Gagal menyelesaikan tugas.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan.', 'error');
        } finally {
            this.completeSubmitting = false;
        }
    },

    openCancelModal(task, manpowerName = '') {
        this.cancelTaskTarget = { ...task, manpowerName };
        this.cancelNotes = '';
        this.cancelModalOpen = true;
    },

    async submitCancelTask() {
        if (!this.cancelTaskTarget) return;
        this.cancelSubmitting = true;
        try {
            const { ok, data } = await window.apiFetch(`/ajax/tasks/${this.cancelTaskTarget.id}/cancel`, {
                method: 'POST',
                body: JSON.stringify({ notes: this.cancelNotes }),
            });
            if (ok) {
                window.notifyToast(data.message || 'Tugas berhasil dibatalkan.', 'info');
                this.cancelModalOpen = false;
                this.cancelTaskTarget = null;
                await this.fetchSummary(true);
            } else {
                window.notifyToast(data.message || 'Gagal membatalkan tugas.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan.', 'error');
        } finally {
            this.cancelSubmitting = false;
        }
    },

    // --- Modal Quick Assign Ad-Hoc ---

    openAdhocModal(manpowerId = '') {
        this.adhocErrors = {};
        this.adhocForm = {
            manpower_id: manpowerId ? String(manpowerId) : '',
            location_id: '',
            asset_id: '',
            title: '',
            description: '',
            estimated_minutes: 30,
            scheduled_date: this.payload?.date || new Date().toISOString().slice(0, 10),
            auto_start: true,
            checklists: [],
        };
        this.adhocModalOpen = true;
    },

    addAdhocChecklistItem() {
        if (!Array.isArray(this.adhocForm.checklists)) {
            this.adhocForm.checklists = [];
        }
        this.adhocForm.checklists.push('');
    },

    removeAdhocChecklistItem(index) {
        if (!Array.isArray(this.adhocForm.checklists)) return;
        this.adhocForm.checklists.splice(index, 1);
    },

    async submitAdhocTask() {
        this.adhocSubmitting = true;
        this.adhocErrors = {};
        try {
            const cleanChecklists = (this.adhocForm.checklists || [])
                .map(item => String(item || '').trim())
                .filter(Boolean);
            const payload = {
                ...this.adhocForm,
                manpower_id: Number(this.adhocForm.manpower_id),
                location_id: this.adhocForm.location_id ? Number(this.adhocForm.location_id) : null,
                asset_id: this.adhocForm.asset_id ? Number(this.adhocForm.asset_id) : null,
                estimated_minutes: Number(this.adhocForm.estimated_minutes),
                auto_start: Boolean(this.adhocForm.auto_start),
                checklists: cleanChecklists,
            };
            const { ok, status, data } = await window.apiFetch('/ajax/tasks/adhoc', {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            if (ok) {
                if (data.warning) {
                    window.notifyToast(data.warning, 'warning', 'Tugas Masuk Antrean');
                } else {
                    window.notifyToast(data.message || 'Tugas tidak tetap berhasil dibuat.', 'success');
                }
                this.adhocModalOpen = false;
                await this.fetchSummary(true);
            } else if (status === 422 && data.errors) {
                this.adhocErrors = data.errors;
                window.notifyToast('Periksa kembali isian form tugas.', 'error');
            } else {
                window.notifyToast(data.message || 'Gagal membuat tugas tidak tetap.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat menyimpan tugas.', 'error');
        } finally {
            this.adhocSubmitting = false;
        }
    },

    async generateTodaySchedules() {
        this.isSyncingSchedules = true;
        try {
            const { ok, data } = await window.apiFetch('/ajax/schedules/generate-today', {
                method: 'POST',
            });
            if (ok) {
                const created = data.created_count ?? 0;
                const skipped = data.skipped_count ?? 0;
                window.notifyToast(
                    `${data.message || 'Sinkronisasi selesai.'} (${created} dibuat, ${skipped} sudah ada)`,
                    'success',
                    'Jadwal Tetap Hari Ini'
                );
                await this.fetchSummary(true);
            } else {
                window.notifyToast(data.message || 'Gagal menyinkronkan jadwal tetap.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat sinkronisasi jadwal.', 'error');
        } finally {
            this.isSyncingSchedules = false;
        }
    },
}));

/**
 * Komponen Alpine.js untuk Matriks Jadwal Tetap per Tanggal (ala MS Project).
 */
Alpine.data('scheduleMatrix', (initialData = null) => ({
    startDate: initialData?.start_date || new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' }),
    days: Number(initialData?.days || 7),
    division: initialData?.filters?.division || '',
    locationId: initialData?.filters?.location_id ? String(initialData.filters.location_id) : '',
    search: initialData?.filters?.search || '',

    dates: Array.isArray(initialData?.dates) ? initialData.dates : [],
    manpowers: Array.isArray(initialData?.manpowers) ? initialData.manpowers : [],
    availableDivisions: Array.isArray(initialData?.divisions) ? initialData.divisions : [],
    flatTasks: Array.isArray(initialData?.tasks) ? initialData.tasks : [],

    isLoading: false,
    isSyncing: false,
    errorMessage: '',

    // Modal Tambah Tugas Cepat (klik sel)
    createModalOpen: false,
    createModalTab: 'task', // 'task' | 'leave'
    createSubmitting: false,
    createErrors: {},
    createForm: {
        manpower_id: '',
        manpower_name: '',
        manpower_division: '',
        location_id: '',
        scheduled_date: '',
        scheduled_date_label: '',
        title: '',
        description: '',
        scheduled_start_time: '08:00',
        estimated_minutes: 60,
        checklists: [],
    },

    // State Form Cuti / Izin / Sakit / Off di dalam Modal Sel
    leaveSubmitting: false,
    leaveDeleting: false,
    leaveErrors: {},
    leaveForm: {
        id: null,
        manpower_id: '',
        leave_date: '',
        type: 'cuti',
        notes: '',
    },

    // Modal Edit Tugas Cepat (klik chip tugas)
    editModalOpen: false,
    editSubmitting: false,
    editDeleting: false,
    editErrors: {},
    editForm: {
        id: null,
        manpower_id: '',
        location_id: '',
        scheduled_date: '',
        title: '',
        description: '',
        scheduled_start_time: '08:00',
        estimated_minutes: 60,
        status: 'pending',
    },

    init() {
        if (!initialData || (!this.dates.length && !this.manpowers.length)) {
            this.fetchMatrix(false);
        } else if (!this.dates.length) {
            this.dates = this.buildFallbackDates(this.startDate, this.days);
        }
    },

    get divisions() {
        if (this.availableDivisions.length > 0) {
            return this.availableDivisions;
        }
        const list = (this.manpowers || [])
            .map(m => m.division)
            .filter(Boolean);
        return [...new Set(list)].sort();
    },

    get rangeLabel() {
        if (!this.dates.length) return '';
        const first = this.dates[0];
        const last = this.dates[this.dates.length - 1];
        const firstYear = String(first?.date || '').slice(0, 4);
        const lastYear = String(last?.date || '').slice(0, 4);
        const includeYear = this.days >= 90 || (firstYear && lastYear && firstYear !== lastYear);

        const fmt = (d) => {
            const num = d?.day_num ?? d?.day_number;
            const month = d?.month_short ?? d?.month_name;
            const year = String(d?.date || '').slice(0, 4);
            if (num && month) {
                return includeYear && year ? `${num} ${month} ${year}` : `${num} ${month}`;
            }
            return this.formatDateReadable(d?.date || d);
        };
        return `${fmt(first)} – ${fmt(last)}`;
    },

    buildFallbackDates(startStr, count) {
        const result = [];
        const base = new Date(`${startStr}T00:00:00`);
        const todayStr = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
        const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        for (let i = 0; i < count; i++) {
            const d = new Date(base);
            d.setDate(base.getDate() + i);
            const iso = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            const dow = d.getDay();
            result.push({
                date: iso,
                day_short: dayNames[dow],
                day_num: String(d.getDate()).padStart(2, '0'),
                month_short: monthNames[d.getMonth()],
                is_today: iso === todayStr,
                is_weekend: dow === 0 || dow === 6,
            });
        }
        return result;
    },

    formatDateReadable(dateStr) {
        if (!dateStr) return '-';
        const parsed = new Date(`${dateStr}T00:00:00`);
        if (Number.isNaN(parsed.getTime())) return dateStr;
        return parsed.toLocaleDateString('id-ID', {
            weekday: 'short',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    },

    applyPayload(data) {
        if (!data) return;
        if (data.start_date) this.startDate = data.start_date;
        if (data.days) this.days = Number(data.days);
        this.dates = Array.isArray(data.dates) && data.dates.length
            ? data.dates
            : this.buildFallbackDates(this.startDate, this.days);
        this.manpowers = Array.isArray(data.manpowers) ? data.manpowers : [];
        if (Array.isArray(data.divisions)) {
            this.availableDivisions = data.divisions;
        }
        this.flatTasks = Array.isArray(data.tasks) ? data.tasks : [];
    },

    async fetchMatrix(silent = false) {
        if (!silent) this.isLoading = true;
        this.errorMessage = '';

        try {
            const params = new URLSearchParams({
                start_date: this.startDate,
                days: String(this.days),
            });
            if (this.division) params.set('division', this.division);
            if (this.locationId) params.set('location_id', this.locationId);
            if (this.search.trim()) params.set('search', this.search.trim());

            const { ok, data } = await window.apiFetch(`/ajax/fixed-schedules/matrix?${params.toString()}`);
            if (ok && data) {
                this.applyPayload(data);
            } else {
                this.errorMessage = data?.message || 'Gagal memuat data matriks jadwal tetap.';
                if (!silent) window.notifyToast(this.errorMessage, 'error');
            }
        } catch {
            this.errorMessage = 'Koneksi terputus saat memuat matriks jadwal tetap.';
            if (!silent) window.notifyToast(this.errorMessage, 'error');
        } finally {
            this.isLoading = false;
        }
    },

    setRange(newDays) {
        if (this.days === Number(newDays)) return;
        this.days = Number(newDays);
        this.fetchMatrix(false);
    },

    shiftDate(offsetDays) {
        const base = new Date(`${this.startDate}T00:00:00`);
        if (Number.isNaN(base.getTime())) return;
        base.setDate(base.getDate() + offsetDays);
        this.startDate = `${base.getFullYear()}-${String(base.getMonth() + 1).padStart(2, '0')}-${String(base.getDate()).padStart(2, '0')}`;
        this.fetchMatrix(false);
    },

    goToday() {
        this.startDate = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
        this.fetchMatrix(false);
    },

    getCellLeave(mp, dateStr) {
        if (!mp?.leaves_by_date || !dateStr) return null;
        return mp.leaves_by_date[dateStr] || null;
    },

    getLeaveLabel(type) {
        switch (String(type || '').toLowerCase()) {
            case 'cuti': return 'CUTI';
            case 'izin': return 'IZIN';
            case 'sakit': return 'SAKIT';
            case 'off': return 'LIBUR / OFF';
            default: return String(type || 'OFF').toUpperCase();
        }
    },

    getLeaveCellClasses(mp, dateObj) {
        const leave = this.getCellLeave(mp, dateObj?.date);
        if (leave) {
            switch (String(leave.type || '').toLowerCase()) {
                case 'sakit':
                    return 'bg-rose-50/70 hover:bg-rose-100/70';
                case 'cuti':
                    return 'bg-amber-50/70 hover:bg-amber-100/70';
                case 'izin':
                    return 'bg-sky-50/70 hover:bg-sky-100/70';
                case 'off':
                default:
                    return 'bg-slate-100 hover:bg-slate-200/70';
            }
        }
        if (dateObj?.is_today) {
            return 'bg-blue-50/25 hover:bg-blue-50/60';
        }
        if (dateObj?.is_weekend) {
            return 'bg-slate-50/70 hover:bg-slate-100/80';
        }
        return 'bg-white hover:bg-blue-50/30';
    },

    getLeaveBadgeClasses(type) {
        switch (String(type || '').toLowerCase()) {
            case 'sakit':
                return 'bg-rose-100 text-rose-800 border-rose-200';
            case 'cuti':
                return 'bg-amber-100 text-amber-800 border-amber-200';
            case 'izin':
                return 'bg-sky-100 text-sky-800 border-sky-200';
            case 'off':
            default:
                return 'bg-slate-200 text-slate-700 border-slate-300';
        }
    },

    getTasksForCell(mp, dateStr) {
        let tasks = [];
        if (mp?.tasks_by_date && Array.isArray(mp.tasks_by_date[dateStr])) {
            tasks = mp.tasks_by_date[dateStr];
        } else if (Array.isArray(mp?.tasks)) {
            tasks = mp.tasks.filter(t => String(t.scheduled_date).slice(0, 10) === dateStr);
        } else if (this.flatTasks.length > 0) {
            tasks = this.flatTasks.filter(
                t => Number(t.manpower_id) === Number(mp.id) && String(t.scheduled_date).slice(0, 10) === dateStr
            );
        }

        return [...tasks].sort((a, b) => {
            const ta = String(a.scheduled_start_time || '99:99');
            const tb = String(b.scheduled_start_time || '99:99');
            return ta.localeCompare(tb);
        });
    },

    getChipClasses(status) {
        switch (status) {
            case 'in_progress':
                return 'bg-blue-50 text-blue-800 border-blue-200 hover:bg-blue-100';
            case 'completed':
                return 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100';
            case 'cancelled':
                return 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200/70 line-through opacity-75';
            case 'pending':
            default:
                return 'bg-amber-50 text-amber-900 border-amber-200 hover:bg-amber-100';
        }
    },

    getStatusDotClass(status) {
        switch (status) {
            case 'in_progress':
                return 'bg-blue-500';
            case 'completed':
                return 'bg-emerald-500';
            case 'cancelled':
                return 'bg-slate-400';
            case 'pending':
            default:
                return 'bg-amber-500';
        }
    },

    formatTimeShort(timeStr) {
        if (!timeStr) return '--:--';
        return String(timeStr).slice(0, 5);
    },

    getInitials(name) {
        if (!name) return 'GA';
        const parts = name.trim().split(/\s+/);
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    },

    formatDateDayLabel(dateStr) {
        if (!dateStr) return '-';
        const parsed = new Date(`${String(dateStr).slice(0, 10)}T00:00:00`);
        if (Number.isNaN(parsed.getTime())) return dateStr;
        return parsed.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    },

    getWorkloadBarSegments(mp) {
        const capacity = Math.max(1, Number(mp?.workload?.capacity_minutes || 480));
        const active = Number(mp?.workload?.active_minutes || 0);
        const pending = Number(mp?.workload?.pending_minutes || 0);
        const completed = Number(mp?.workload?.completed_minutes || 0);
        const total = active + pending + completed;
        const scale = total > capacity ? (100 / total) : (100 / capacity);

        return {
            active: Math.round(active * scale * 10) / 10,
            pending: Math.round(pending * scale * 10) / 10,
            completed: Math.round(completed * scale * 10) / 10,
        };
    },

    // --- Sinkronisasi Template Rutin ke Rentang Tanggal Aktif ---

    async syncTemplates() {
        this.isSyncing = true;
        try {
            const { ok, data } = await window.apiFetch('/ajax/fixed-schedules/matrix/sync', {
                method: 'POST',
                body: JSON.stringify({
                    start_date: this.startDate,
                    days: this.days,
                }),
            });

            if (ok) {
                const created = data.created_count ?? data.created ?? 0;
                const skipped = data.skipped_count ?? data.skipped ?? 0;
                window.notifyToast(
                    `${data.message || 'Sinkronisasi template rutin selesai.'} (${created} dibuat, ${skipped} sudah ada)`,
                    'success',
                    'Matriks Jadwal Tetap'
                );
                await this.fetchMatrix(true);
            } else {
                window.notifyToast(data?.message || 'Gagal menyinkronkan template rutin.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat menyinkronkan template.', 'error');
        } finally {
            this.isSyncing = false;
        }
    },

    // --- Modal Tambah Tugas Cepat di Sel ---

    openCreateModal(mp, dateObj) {
        const dateStr = typeof dateObj === 'string' ? dateObj : dateObj?.date;
        const existingLeave = this.getCellLeave(mp, dateStr);
        this.createModalTab = 'task';
        this.createErrors = {};
        this.leaveErrors = {};
        this.createForm = {
            manpower_id: String(mp.id),
            manpower_name: mp.name,
            manpower_division: mp.division || '',
            location_id: '',
            asset_id: '',
            scheduled_date: dateStr,
            scheduled_date_label: this.formatDateReadable(dateStr),
            title: '',
            description: '',
            scheduled_start_time: '08:00',
            estimated_minutes: 60,
            checklists: [],
        };
        this.leaveForm = {
            id: existingLeave?.id || null,
            manpower_id: String(mp.id),
            leave_date: dateStr,
            type: existingLeave?.type || 'cuti',
            notes: existingLeave?.notes || '',
        };
        this.createModalOpen = true;
        this.$nextTick(() => {
            this.$refs.createTitleInput?.focus();
        });
    },

    async submitLeave() {
        this.leaveSubmitting = true;
        this.leaveErrors = {};
        try {
            const payload = {
                manpower_id: Number(this.leaveForm.manpower_id),
                leave_date: this.leaveForm.leave_date,
                date: this.leaveForm.leave_date,
                type: this.leaveForm.type,
                notes: this.leaveForm.notes ? String(this.leaveForm.notes).trim() : null,
            };

            const { ok, status, data } = await window.apiFetch('/ajax/manpower-leaves', {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            if (ok) {
                window.notifyToast(data?.message || 'Status izin/off manpower berhasil disimpan.', 'success');
                this.createModalOpen = false;
                await this.fetchMatrix(true);
            } else if (status === 422 && data?.errors) {
                this.leaveErrors = data.errors;
                window.notifyToast('Periksa kembali isian status izin/off.', 'error');
            } else {
                window.notifyToast(data?.message || 'Gagal menyimpan status izin/off.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat menyimpan status izin/off.', 'error');
        } finally {
            this.leaveSubmitting = false;
        }
    },

    async deleteLeave() {
        if (!this.leaveForm.id) return;
        this.leaveDeleting = true;
        try {
            const { ok, data } = await window.apiFetch(`/ajax/manpower-leaves/${this.leaveForm.id}`, {
                method: 'DELETE',
            });

            if (ok) {
                window.notifyToast(data?.message || 'Status izin/off berhasil dihapus.', 'info');
                this.createModalOpen = false;
                await this.fetchMatrix(true);
            } else {
                window.notifyToast(data?.message || 'Gagal menghapus status izin/off.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat menghapus status izin/off.', 'error');
        } finally {
            this.leaveDeleting = false;
        }
    },

    addCreateChecklistItem() {
        if (!Array.isArray(this.createForm.checklists)) {
            this.createForm.checklists = [];
        }
        this.createForm.checklists.push('');
    },

    removeCreateChecklistItem(index) {
        if (!Array.isArray(this.createForm.checklists)) return;
        this.createForm.checklists.splice(index, 1);
    },

    async submitCreateTask() {
        this.createSubmitting = true;
        this.createErrors = {};
        try {
            const cleanChecklists = (this.createForm.checklists || [])
                .map(item => String(item || '').trim())
                .filter(Boolean);
            const payload = {
                manpower_id: Number(this.createForm.manpower_id),
                location_id: this.createForm.location_id ? Number(this.createForm.location_id) : null,
                asset_id: this.createForm.asset_id ? Number(this.createForm.asset_id) : null,
                scheduled_date: this.createForm.scheduled_date,
                title: this.createForm.title,
                description: this.createForm.description,
                scheduled_start_time: this.createForm.scheduled_start_time,
                estimated_minutes: Number(this.createForm.estimated_minutes),
                checklists: cleanChecklists,
            };

            const { ok, status, data } = await window.apiFetch('/ajax/fixed-schedules/matrix/tasks', {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            if (ok) {
                window.notifyToast(data?.message || 'Tugas jadwal tetap berhasil ditambahkan.', 'success');
                this.createModalOpen = false;
                await this.fetchMatrix(true);
            } else if (status === 422 && data?.errors) {
                this.createErrors = data.errors;
                window.notifyToast('Periksa kembali isian form tugas.', 'error');
            } else {
                window.notifyToast(data?.message || 'Gagal menyimpan tugas jadwal tetap.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat menyimpan tugas.', 'error');
        } finally {
            this.createSubmitting = false;
        }
    },

    // --- Modal Edit / Hapus Tugas Cepat ---

    openEditModal(task, mp) {
        this.editErrors = {};
        this.editForm = {
            id: task.id,
            manpower_id: String(task.manpower_id || mp?.id || ''),
            location_id: task.location_id ? String(task.location_id) : '',
            asset_id: task.asset_id ? String(task.asset_id) : '',
            scheduled_date: String(task.scheduled_date || '').slice(0, 10),
            title: task.title || '',
            description: task.description || '',
            scheduled_start_time: task.scheduled_start_time ? String(task.scheduled_start_time).slice(0, 5) : '08:00',
            estimated_minutes: Number(task.estimated_minutes || 60),
            status: task.status || 'pending',
        };
        this.editModalOpen = true;
        this.$nextTick(() => {
            this.$refs.editTitleInput?.focus();
        });
    },

    canDeleteEditTask() {
        return ['pending', 'cancelled'].includes(this.editForm.status);
    },

    async submitEditTask() {
        if (!this.editForm.id) return;
        this.editSubmitting = true;
        this.editErrors = {};
        try {
            const payload = {
                manpower_id: Number(this.editForm.manpower_id),
                location_id: this.editForm.location_id ? Number(this.editForm.location_id) : null,
                asset_id: this.editForm.asset_id ? Number(this.editForm.asset_id) : null,
                scheduled_date: this.editForm.scheduled_date,
                title: this.editForm.title,
                description: this.editForm.description,
                scheduled_start_time: this.editForm.scheduled_start_time,
                estimated_minutes: Number(this.editForm.estimated_minutes),
            };

            const { ok, status, data } = await window.apiFetch(`/ajax/fixed-schedules/matrix/tasks/${this.editForm.id}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });

            if (ok) {
                window.notifyToast(data?.message || 'Tugas berhasil diperbarui.', 'success');
                this.editModalOpen = false;
                await this.fetchMatrix(true);
            } else if (status === 422 && data?.errors) {
                this.editErrors = data.errors;
                window.notifyToast('Periksa kembali isian form edit tugas.', 'error');
            } else {
                window.notifyToast(data?.message || 'Gagal memperbarui tugas.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat memperbarui tugas.', 'error');
        } finally {
            this.editSubmitting = false;
        }
    },

    async deleteEditTask() {
        if (!this.editForm.id || !this.canDeleteEditTask()) return;
        if (!window.confirm('Hapus tugas jadwal tetap ini dari tanggal tersebut?')) return;

        this.editDeleting = true;
        try {
            const { ok, data } = await window.apiFetch(`/ajax/fixed-schedules/matrix/tasks/${this.editForm.id}`, {
                method: 'DELETE',
            });

            if (ok) {
                window.notifyToast(data?.message || 'Tugas berhasil dihapus.', 'info');
                this.editModalOpen = false;
                await this.fetchMatrix(true);
            } else {
                window.notifyToast(data?.message || 'Gagal menghapus tugas.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat menghapus tugas.', 'error');
        } finally {
            this.editDeleting = false;
        }
    },
}));

/**
 * Komponen Alpine.js untuk Portal Mobile-First Staff Manpower (/my-tasks).
 */
Alpine.data('myTasksBoard', (initialPayload = null) => ({
    payload: initialPayload || {
        server_now: new Date().toISOString(),
        manpower: null,
        active_task: null,
        tasks: [],
    },
    clockOffsetMs: 0,
    nowMs: Date.now(),
    isLoading: false,
    startingTaskId: null,
    submittingTask: false,
    uploadingDrafts: false,
    deletingEvidenceId: null,
    togglingChecklistId: null,
    addingMaterial: false,
    deletingMaterialId: null,
    materialErrors: {},
    materialForm: {
        name: '',
        quantity: 1,
        unit: 'pcs',
        unit_cost: 0,
        notes: '',
    },

    pairDrafts: [], // [{ uid, beforeFile, beforePreviewUrl, beforeDescription, afterFile, afterPreviewUrl, afterDescription }]
    submitNotes: '',

    previewUrl: null,
    previewTitle: '',
    previewDesc: '',

    // State Pemindai QR Kamera HP & Input Manual
    qrModalOpen: false,
    qrScannerStarting: false,
    qrScannerActive: false,
    qrCameraError: '',
    qrManualCode: '',
    qrLookupLoading: false,
    qrLookupError: '',
    qrLookupResult: null,
    qrScannedCode: '',
    _html5QrCode: null,

    _tickTimer: null,
    _pollTimer: null,

    init() {
        this.pairDrafts = [this.createEmptyPair()];
        if (this.payload?.server_now) {
            this.syncClock(this.payload.server_now);
        }
        if (!initialPayload) {
            this.fetchTasks(true);
        }

        this._tickTimer = setInterval(() => {
            this.nowMs = Date.now();
        }, 1000);

        this._pollTimer = setInterval(() => {
            this.fetchTasks(true);
        }, 20000);
    },

    destroy() {
        if (this._tickTimer) clearInterval(this._tickTimer);
        if (this._pollTimer) clearInterval(this._pollTimer);
        this.stopQrCamera();
        this.clearAllDraftPreviews();
    },

    syncClock(serverNowIso) {
        const parsed = Date.parse(serverNowIso);
        if (!Number.isNaN(parsed)) {
            this.clockOffsetMs = Date.now() - parsed;
        }
    },

    async fetchTasks(silent = false) {
        if (!silent) this.isLoading = true;
        try {
            const { ok, data } = await window.apiFetch('/ajax/my-tasks');
            if (ok && data) {
                this.payload = data;
                if (data.server_now) {
                    this.syncClock(data.server_now);
                }
            } else if (!silent) {
                window.notifyToast(data?.message || 'Gagal memuat daftar tugas.', 'error');
            }
        } catch {
            if (!silent) {
                window.notifyToast('Koneksi terputus saat memuat tugas.', 'error');
            }
        } finally {
            this.isLoading = false;
        }
    },

    get activeTask() {
        return this.payload?.active_task || null;
    },

    get revisionTasks() {
        return (this.payload?.tasks || []).filter(t => t.status === 'revision');
    },

    get pendingTasks() {
        return (this.payload?.tasks || []).filter(t => t.status === 'pending');
    },

    get waitingApprovalTasks() {
        return (this.payload?.tasks || []).filter(t => t.status === 'waiting_approval');
    },

    get completedTodayTasks() {
        return (this.payload?.tasks || []).filter(t => t.status === 'completed');
    },

    getCountdownInfo(task) {
        if (!task || !task.target_finish_at) {
            return {
                diffSeconds: 0,
                formatted: '00:00:00',
                state: 'normal',
                targetTimeLabel: '-',
            };
        }

        const targetMs = Date.parse(task.target_finish_at);
        const serverNowEstimated = this.nowMs - this.clockOffsetMs;
        const diffSeconds = Math.floor((targetMs - serverNowEstimated) / 1000);

        const absSeconds = Math.abs(diffSeconds);
        const hours = Math.floor(absSeconds / 3600);
        const minutes = Math.floor((absSeconds % 3600) / 60);
        const seconds = absSeconds % 60;
        const pad = (n) => String(n).padStart(2, '0');
        const formattedBase = `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;

        let state = 'normal';
        if (diffSeconds < 0) {
            state = 'overdue';
        } else if (diffSeconds <= 300) {
            state = 'warning';
        }

        const targetTimeLabel = new Date(targetMs).toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Asia/Jakarta',
        });

        return {
            diffSeconds,
            formatted: diffSeconds < 0 ? `+${formattedBase}` : formattedBase,
            state,
            targetTimeLabel,
        };
    },

    async startTask(taskId, qrCode = null) {
        this.startingTaskId = taskId;
        try {
            const coords = await this.getOptionalGpsCoordinates(3000);
            const payload = {
                ...(coords ? { latitude: coords.latitude, longitude: coords.longitude } : {}),
                ...(qrCode ? { qr_code: qrCode } : {}),
            };
            const { ok, status, data } = await window.apiFetch(`/ajax/my-tasks/${taskId}/start`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            if (ok) {
                window.notifyToast(
                    data?.message || (qrCode ? 'Tugas dimulai dengan verifikasi QR Lokasi!' : 'Tugas dimulai. Selamat bekerja!'),
                    'success'
                );
                this.submitNotes = '';
                this.resetMaterialForm();
                this.clearAllDraftPreviews();
                if (this.qrModalOpen) {
                    await this.closeQrScanner();
                }
                await this.fetchTasks(true);
            } else if (status === 409) {
                window.notifyToast(data?.message || 'Anda masih memiliki tugas yang sedang dikerjakan.', 'warning', 'Tugas Aktif Masih Berjalan');
            } else {
                window.notifyToast(data?.message || 'Gagal memulai tugas.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat memulai tugas.', 'error');
        } finally {
            this.startingTaskId = null;
        }
    },

    get qrLocationTasks() {
        if (!this.qrLookupResult || this.qrLookupResult.type !== 'location') {
            return [];
        }
        if (Array.isArray(this.qrLookupResult.matching_task_ids)) {
            const matchingIds = this.qrLookupResult.matching_task_ids.map(id => Number(id));
            return (this.payload?.tasks || []).filter(t =>
                matchingIds.includes(Number(t.id)) && (t.status === 'pending' || t.status === 'revision')
            );
        }
        if (Array.isArray(this.qrLookupResult.tasks)) {
            return this.qrLookupResult.tasks;
        }
        const locId = this.qrLookupResult.location?.id;
        return [...this.revisionTasks, ...this.pendingTasks].filter(
            t => String(t.location_id || '') === String(locId || '')
        );
    },

    openQrScanner() {
        this.qrModalOpen = true;
        this.qrCameraError = '';
        this.qrLookupError = '';
        this.qrLookupResult = null;
        this.qrManualCode = '';
        this.qrScannedCode = '';
        this.$nextTick(() => {
            this.startQrCamera();
        });
    },

    async closeQrScanner() {
        await this.stopQrCamera();
        this.qrModalOpen = false;
    },

    async startQrCamera() {
        await this.stopQrCamera();

        const readerEl = document.getElementById('my-tasks-qr-reader');
        if (!readerEl) return;

        this.qrScannerStarting = true;
        this.qrCameraError = '';

        if (typeof navigator === 'undefined' || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.qrCameraError = 'Kamera tidak tersedia atau akses diblokir browser. Gunakan Input Manual Kode QR di bawah.';
            this.qrScannerStarting = false;
            return;
        }

        try {
            const scanner = new Html5Qrcode('my-tasks-qr-reader');
            this._html5QrCode = scanner;
            await scanner.start(
                { facingMode: 'environment' },
                {
                    fps: 10,
                    qrbox: { width: 220, height: 220 },
                },
                (decodedText) => {
                    this.onQrDecoded(decodedText);
                },
                () => {}
            );
            this.qrScannerActive = true;
        } catch {
            this.qrCameraError = 'Tidak dapat mengakses kamera belakang. Pastikan izin kamera aktif atau gunakan Input Manual Kode QR di bawah.';
            this.qrScannerActive = false;
            this._html5QrCode = null;
        } finally {
            this.qrScannerStarting = false;
        }
    },

    async stopQrCamera() {
        const scanner = this._html5QrCode;
        this._html5QrCode = null;
        if (!scanner) {
            this.qrScannerActive = false;
            return;
        }
        try {
            if (this.qrScannerActive) {
                await scanner.stop();
            }
            await scanner.clear();
        } catch {
            // Abaikan error saat menghentikan stream kamera yang sudah berhenti
        } finally {
            this.qrScannerActive = false;
        }
    },

    async onQrDecoded(decodedText) {
        if (this.qrLookupLoading) return;
        const code = String(decodedText || '').trim();
        if (!code) return;

        await this.stopQrCamera();
        this.qrManualCode = code;
        await this.lookupQrCode(code);
    },

    async submitManualQr() {
        const code = String(this.qrManualCode || '').trim();
        if (!code) {
            this.qrLookupError = 'Masukkan kode QR terlebih dahulu.';
            return;
        }
        await this.stopQrCamera();
        await this.lookupQrCode(code);
    },

    async lookupQrCode(code) {
        this.qrLookupLoading = true;
        this.qrLookupError = '';
        this.qrLookupResult = null;
        this.qrScannedCode = code;

        try {
            const isDirectLocationScan = /^(ga-loc:\d+|.*\/locations\/\d+)/i.test(code);

            if (isDirectLocationScan) {
                const { ok, data } = await window.apiFetch('/ajax/my-tasks/qr-scan', {
                    method: 'POST',
                    body: JSON.stringify({ code }),
                });

                if (!ok || !data) {
                    this.qrLookupError = data?.message || 'Kode QR lokasi tidak dikenali atau tidak ditemukan.';
                    return;
                }

                if (data.verified) {
                    window.notifyToast(data.message || 'QR lokasi terverifikasi untuk tugas yang sedang dikerjakan.', 'success');
                    await this.closeQrScanner();
                    await this.fetchTasks(true);
                    return;
                }

                this.qrLookupResult = data;
                return;
            }

            const { ok, data } = await window.apiFetch('/ajax/my-tasks/qr-lookup', {
                method: 'POST',
                body: JSON.stringify({ qr_code: code }),
            });

            if (!ok || !data) {
                this.qrLookupError = data?.message || 'Kode QR tidak dikenali atau tidak ditemukan.';
                return;
            }

            if (
                data.type === 'location'
                && this.activeTask
                && String(this.activeTask.location_id || '') === String(data.location?.id || '')
            ) {
                const scanRes = await window.apiFetch('/ajax/my-tasks/qr-scan', {
                    method: 'POST',
                    body: JSON.stringify({ code: `/locations/${data.location.id}` }),
                });

                if (scanRes.ok && scanRes.data?.verified) {
                    window.notifyToast(scanRes.data.message || 'QR lokasi terverifikasi untuk tugas yang sedang dikerjakan.', 'success');
                    await this.closeQrScanner();
                    await this.fetchTasks(true);
                    return;
                }
            }

            this.qrLookupResult = data;
        } catch {
            this.qrLookupError = 'Terjadi kesalahan jaringan saat memverifikasi kode QR.';
        } finally {
            this.qrLookupLoading = false;
        }
    },

    resetQrScan() {
        this.qrLookupResult = null;
        this.qrLookupError = '';
        this.qrScannedCode = '';
        this.qrManualCode = '';
        this.$nextTick(() => {
            this.startQrCamera();
        });
    },

    getOptionalGpsCoordinates(timeoutMs = 3000) {
        return new Promise((resolve) => {
            if (typeof navigator === 'undefined' || !navigator.geolocation) {
                resolve(null);
                return;
            }

            let settled = false;
            const timer = setTimeout(() => {
                if (!settled) {
                    settled = true;
                    resolve(null);
                }
            }, timeoutMs + 200);

            try {
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        if (settled) return;
                        settled = true;
                        clearTimeout(timer);
                        resolve({
                            latitude: pos.coords.latitude,
                            longitude: pos.coords.longitude,
                        });
                    },
                    () => {
                        if (settled) return;
                        settled = true;
                        clearTimeout(timer);
                        resolve(null);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: timeoutMs,
                        maximumAge: 60000,
                    }
                );
            } catch {
                if (!settled) {
                    settled = true;
                    clearTimeout(timer);
                    resolve(null);
                }
            }
        });
    },

    formatDateDayLabel(dateStr) {
        if (!dateStr) return '-';
        const parsed = new Date(`${String(dateStr).slice(0, 10)}T00:00:00`);
        if (Number.isNaN(parsed.getTime())) return dateStr;
        return parsed.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    },

    createEmptyPair(taskChecklistId = null) {
        return {
            uid: `pair-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
            taskChecklistId: taskChecklistId !== null && taskChecklistId !== undefined ? Number(taskChecklistId) : null,
            beforeFile: null,
            beforePreviewUrl: null,
            beforeDescription: '',
            beforeLatitude: null,
            beforeLongitude: null,
            beforeCapturedAt: null,
            beforeProcessing: false,
            afterFile: null,
            afterPreviewUrl: null,
            afterDescription: '',
            afterLatitude: null,
            afterLongitude: null,
            afterCapturedAt: null,
            afterProcessing: false,
        };
    },

    getEvidencePairs(task, checklistId = undefined) {
        return window.buildChecklistEvidencePairs(task, 'Pasangan', checklistId);
    },

    getDraftPairTitle(pair, idx) {
        if (pair?.taskChecklistId) {
            const checklists = this.activeTask?.checklists || [];
            const clIndex = checklists.findIndex(c => Number(c.id) === Number(pair.taskChecklistId));
            if (clIndex !== -1) {
                return `${clIndex + 1}. ${checklists[clIndex].label}`;
            }
        }

        return `Pasangan Baru #${idx + 1}`;
    },

    getDraftsForChecklist(checklistId = null) {
        if (checklistId === null || checklistId === undefined) {
            return this.pairDrafts.filter(p => p.taskChecklistId === null || p.taskChecklistId === undefined);
        }
        const targetId = Number(checklistId);
        return this.pairDrafts.filter(p => Number(p.taskChecklistId) === targetId);
    },

    addPairDraft(taskChecklistId = null) {
        this.pairDrafts.push(this.createEmptyPair(taskChecklistId));
    },

    removePairDraft(uid) {
        const pair = this.pairDrafts.find(p => p.uid === uid);
        const checklistId = pair?.taskChecklistId ?? null;
        if (pair) {
            if (pair.beforePreviewUrl) URL.revokeObjectURL(pair.beforePreviewUrl);
            if (pair.afterPreviewUrl) URL.revokeObjectURL(pair.afterPreviewUrl);
        }
        this.pairDrafts = this.pairDrafts.filter(p => p.uid !== uid);
        if (checklistId === null && this.getDraftsForChecklist(null).length === 0 && !(this.activeTask?.checklists?.length > 0)) {
            this.pairDrafts.push(this.createEmptyPair(null));
        }
    },

    clearPairSlot(uid, side) {
        const pair = this.pairDrafts.find(p => p.uid === uid);
        if (!pair) return;
        if (side === 'before') {
            if (pair.beforePreviewUrl) URL.revokeObjectURL(pair.beforePreviewUrl);
            pair.beforeFile = null;
            pair.beforePreviewUrl = null;
            pair.beforeDescription = '';
            pair.beforeLatitude = null;
            pair.beforeLongitude = null;
            pair.beforeCapturedAt = null;
            pair.beforeProcessing = false;
        } else {
            if (pair.afterPreviewUrl) URL.revokeObjectURL(pair.afterPreviewUrl);
            pair.afterFile = null;
            pair.afterPreviewUrl = null;
            pair.afterDescription = '';
            pair.afterLatitude = null;
            pair.afterLongitude = null;
            pair.afterCapturedAt = null;
            pair.afterProcessing = false;
        }
    },

    formatGeoTimestampWib(dateInput) {
        const date = dateInput instanceof Date ? dateInput : new Date(dateInput);
        if (Number.isNaN(date.getTime())) return '-';

        const parts = new Intl.DateTimeFormat('en-GB', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
            timeZone: 'Asia/Jakarta',
        }).formatToParts(date);

        const getPart = (type) => parts.find(p => p.type === type)?.value || '';
        const day = getPart('day');
        const month = getPart('month');
        const year = getPart('year');
        const hour = getPart('hour');
        const minute = getPart('minute');
        const second = getPart('second');

        return `${day} ${month} ${year}, ${hour}:${minute}:${second} WIB`;
    },

    async stampGeoTagOnImage(file, { type = 'before', locationName = '', manpowerName = '', latitude = null, longitude = null, capturedAt = new Date() } = {}) {
        const sourceUrl = URL.createObjectURL(file);

        try {
            const img = await new Promise((resolve, reject) => {
                const image = new Image();
                image.onload = () => resolve(image);
                image.onerror = () => reject(new Error('Gagal memuat gambar untuk geo-tag.'));
                image.src = sourceUrl;
            });

            const maxWidth = 1600;
            const naturalWidth = img.naturalWidth || img.width;
            const naturalHeight = img.naturalHeight || img.height;
            const scale = naturalWidth > maxWidth ? (maxWidth / naturalWidth) : 1;
            const width = Math.max(1, Math.round(naturalWidth * scale));
            const height = Math.max(1, Math.round(naturalHeight * scale));

            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');

            if (!ctx) {
                throw new Error('Canvas 2D context tidak tersedia.');
            }

            ctx.drawImage(img, 0, 0, width, height);

            // Ukuran font & padding proporsional agar terbaca jelas di berbagai resolusi
            const fontSize = Math.max(13, Math.min(26, Math.round(width * 0.017)));
            const lineHeight = Math.round(fontSize * 1.45);
            const paddingX = Math.round(fontSize * 1.1);
            const paddingY = Math.round(fontSize * 0.85);
            const bannerHeight = Math.min(Math.round(height * 0.42), paddingY * 2 + lineHeight * 3);
            const bannerTop = height - bannerHeight;

            // Banner gelap semi-transparan di bagian bawah foto
            ctx.fillStyle = 'rgba(15, 23, 42, 0.78)';
            ctx.fillRect(0, bannerTop, width, bannerHeight);

            // Garis pemisah tipis di atas banner
            ctx.fillStyle = 'rgba(255, 255, 255, 0.18)';
            ctx.fillRect(0, bannerTop, width, 1);

            const isAfter = String(type).toLowerCase() === 'after';
            const badgeText = isAfter ? 'AFTER' : 'BEFORE';
            const badgeBg = isAfter ? '#10B981' : '#F59E0B';
            const badgeTextColor = '#0F172A';

            const line1Y = bannerTop + paddingY + fontSize;
            const line2Y = line1Y + lineHeight;
            const line3Y = line2Y + lineHeight;

            ctx.textBaseline = 'alphabetic';

            // Baris 1: Badge [BEFORE / AFTER] + lokasi + nama manpower
            ctx.font = `700 ${fontSize}px ui-sans-serif, system-ui, -apple-system, sans-serif`;
            const badgePadX = Math.round(fontSize * 0.55);
            const badgeWidth = ctx.measureText(badgeText).width + badgePadX * 2;
            const badgeHeight = Math.round(fontSize * 1.3);
            const badgeY = line1Y - fontSize + Math.round((fontSize - badgeHeight) * 0.2);

            ctx.fillStyle = badgeBg;
            if (typeof ctx.roundRect === 'function') {
                ctx.beginPath();
                ctx.roundRect(paddingX, badgeY, badgeWidth, badgeHeight, Math.round(fontSize * 0.3));
                ctx.fill();
            } else {
                ctx.fillRect(paddingX, badgeY, badgeWidth, badgeHeight);
            }

            ctx.fillStyle = badgeTextColor;
            ctx.fillText(badgeText, paddingX + badgePadX, line1Y);

            const infoText = `  \u2022 ${locationName || 'Tanpa Lokasi'} \u2022 ${manpowerName || 'Staff'}`;
            ctx.font = `600 ${fontSize}px ui-sans-serif, system-ui, -apple-system, sans-serif`;
            ctx.fillStyle = '#FFFFFF';
            ctx.fillText(infoText, paddingX + badgeWidth, line1Y, Math.max(50, width - paddingX * 2 - badgeWidth));

            // Baris 2: Tanggal & jam lengkap WIB
            const formattedDate = this.formatGeoTimestampWib(capturedAt);
            ctx.font = `500 ${Math.round(fontSize * 0.94)}px ui-sans-serif, system-ui, -apple-system, sans-serif`;
            ctx.fillStyle = '#E2E8F0';
            ctx.fillText(`Tanggal: ${formattedDate}`, paddingX, line2Y, Math.max(50, width - paddingX * 2));

            // Baris 3: Koordinat GPS
            const hasCoords = latitude !== null && latitude !== undefined && longitude !== null && longitude !== undefined
                && !Number.isNaN(Number(latitude)) && !Number.isNaN(Number(longitude));
            const gpsText = hasCoords
                ? `GPS: ${Number(latitude).toFixed(6)}, ${Number(longitude).toFixed(6)}`
                : 'GPS: Tidak tersedia';
            ctx.fillStyle = hasCoords ? '#7DD3FC' : '#CBD5E1';
            ctx.fillText(gpsText, paddingX, line3Y, Math.max(50, width - paddingX * 2));

            const blob = await new Promise((resolve, reject) => {
                canvas.toBlob(
                    (b) => (b ? resolve(b) : reject(new Error('Gagal membuat file gambar geo-tag.'))),
                    'image/jpeg',
                    0.88
                );
            });

            const baseName = (file.name || 'evidence').replace(/\.[^/.]+$/, '');
            const stampedFile = new File([blob], `${baseName}-geotag.jpg`, {
                type: 'image/jpeg',
                lastModified: Date.now(),
            });
            const previewUrl = URL.createObjectURL(stampedFile);

            return { file: stampedFile, previewUrl };
        } finally {
            URL.revokeObjectURL(sourceUrl);
        }
    },

    async onPairFileSelected(uid, side, event) {
        const file = event.target.files?.[0];
        event.target.value = '';
        if (!file) return;

        if (file.size > 5 * 1024 * 1024) {
            window.notifyToast(`File "${file.name}" melebihi batas 5 MB.`, 'error');
            return;
        }

        const pair = this.pairDrafts.find(p => p.uid === uid);
        if (!pair) return;

        if (side === 'before') {
            pair.beforeProcessing = true;
        } else {
            pair.afterProcessing = true;
        }

        try {
            const coords = await this.getOptionalGpsCoordinates(3000);
            const capturedAt = new Date();
            const latitude = coords?.latitude ?? null;
            const longitude = coords?.longitude ?? null;

            let stamped;
            try {
                stamped = await this.stampGeoTagOnImage(file, {
                    type: side,
                    locationName: this.activeTask?.location_name || 'Tanpa Lokasi',
                    manpowerName: this.payload?.manpower?.name || 'Staff',
                    latitude,
                    longitude,
                    capturedAt,
                });
            } catch {
                stamped = {
                    file,
                    previewUrl: URL.createObjectURL(file),
                };
            }

            if (side === 'before') {
                if (pair.beforePreviewUrl) URL.revokeObjectURL(pair.beforePreviewUrl);
                pair.beforeFile = stamped.file;
                pair.beforePreviewUrl = stamped.previewUrl;
                pair.beforeLatitude = latitude;
                pair.beforeLongitude = longitude;
                pair.beforeCapturedAt = capturedAt.toISOString();
            } else {
                if (pair.afterPreviewUrl) URL.revokeObjectURL(pair.afterPreviewUrl);
                pair.afterFile = stamped.file;
                pair.afterPreviewUrl = stamped.previewUrl;
                pair.afterLatitude = latitude;
                pair.afterLongitude = longitude;
                pair.afterCapturedAt = capturedAt.toISOString();
            }
        } finally {
            if (side === 'before') {
                pair.beforeProcessing = false;
            } else {
                pair.afterProcessing = false;
            }
        }
    },

    clearAllDraftPreviews() {
        for (const p of this.pairDrafts) {
            if (p?.beforePreviewUrl) URL.revokeObjectURL(p.beforePreviewUrl);
            if (p?.afterPreviewUrl) URL.revokeObjectURL(p.afterPreviewUrl);
        }
        this.pairDrafts = [this.createEmptyPair()];
    },

    async uploadPairBatch(type, items, taskChecklistId = null) {
        if (!this.activeTask || items.length === 0) return true;

        // Backend membatasi maksimal 5 foto per request, pecah per chunk 5 agar aman
        for (let i = 0; i < items.length; i += 5) {
            const chunk = items.slice(i, i + 5);
            const formData = new FormData();
            formData.append('type', type);
            formData.append('is_geotagged', '1');
            if (taskChecklistId !== null && taskChecklistId !== undefined) {
                formData.append('task_checklist_id', String(taskChecklistId));
            }

            const geoItem = chunk.find(item => item.latitude != null && item.longitude != null);
            if (geoItem) {
                formData.append('latitude', String(geoItem.latitude));
                formData.append('longitude', String(geoItem.longitude));
            }

            const capturedAt = chunk.find(item => item.capturedAt)?.capturedAt;
            if (capturedAt) {
                formData.append('captured_at', capturedAt);
            }

            chunk.forEach((item, idx) => {
                formData.append(`photos[${idx}]`, item.file);
                formData.append(`descriptions[${idx}]`, item.description || '');
            });

            const { ok, data } = await window.apiFetch(`/ajax/my-tasks/${this.activeTask.id}/evidences`, {
                method: 'POST',
                body: formData,
            });

            if (!ok) {
                const firstError = data?.errors ? Object.values(data.errors).flat()[0] : null;
                window.notifyToast(firstError || data?.message || `Gagal mengunggah foto ${type}.`, 'error');
                return false;
            }
        }

        return true;
    },

    async uploadAllDrafts() {
        if (!this.activeTask) return false;

        const beforeGroups = new Map();
        const afterGroups = new Map();

        for (const p of this.pairDrafts) {
            const groupKey = p.taskChecklistId !== null && p.taskChecklistId !== undefined ? Number(p.taskChecklistId) : 'general';
            if (p.beforeFile) {
                if (!beforeGroups.has(groupKey)) beforeGroups.set(groupKey, []);
                beforeGroups.get(groupKey).push({
                    uid: p.uid,
                    file: p.beforeFile,
                    description: p.beforeDescription,
                    latitude: p.beforeLatitude,
                    longitude: p.beforeLongitude,
                    capturedAt: p.beforeCapturedAt,
                });
            }
            if (p.afterFile) {
                if (!afterGroups.has(groupKey)) afterGroups.set(groupKey, []);
                afterGroups.get(groupKey).push({
                    uid: p.uid,
                    file: p.afterFile,
                    description: p.afterDescription,
                    latitude: p.afterLatitude,
                    longitude: p.afterLongitude,
                    capturedAt: p.afterCapturedAt,
                });
            }
        }

        if (beforeGroups.size === 0 && afterGroups.size === 0) {
            return true;
        }

        this.uploadingDrafts = true;
        try {
            for (const [groupKey, items] of beforeGroups.entries()) {
                const checklistId = groupKey === 'general' ? null : groupKey;
                const okBefore = await this.uploadPairBatch('before', items, checklistId);
                if (!okBefore) return false;

                for (const item of items) {
                    const p = this.pairDrafts.find(d => d.uid === item.uid);
                    if (p) {
                        if (p.beforePreviewUrl) URL.revokeObjectURL(p.beforePreviewUrl);
                        p.beforeFile = null;
                        p.beforePreviewUrl = null;
                        p.beforeDescription = '';
                        p.beforeLatitude = null;
                        p.beforeLongitude = null;
                        p.beforeCapturedAt = null;
                    }
                }
            }

            for (const [groupKey, items] of afterGroups.entries()) {
                const checklistId = groupKey === 'general' ? null : groupKey;
                const okAfter = await this.uploadPairBatch('after', items, checklistId);
                if (!okAfter) {
                    await this.fetchTasks(true);
                    return false;
                }

                for (const p of this.pairDrafts) {
                    if (p.afterPreviewUrl) URL.revokeObjectURL(p.afterPreviewUrl);
                    p.afterFile = null;
                    p.afterPreviewUrl = null;
                    p.afterDescription = '';
                    p.afterLatitude = null;
                    p.afterLongitude = null;
                    p.afterCapturedAt = null;
                }
            }

            this.pairDrafts = [this.createEmptyPair()];
            window.notifyToast('Semua foto draft berhasil diunggah.', 'success');
            await this.fetchTasks(true);
            return true;
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat mengunggah foto.', 'error');
            return false;
        } finally {
            this.uploadingDrafts = false;
        }
    },

    async deleteUploadedEvidence(evidenceId) {
        if (!window.confirm('Hapus foto bukti ini?')) return;
        this.deletingEvidenceId = evidenceId;
        try {
            const { ok, data } = await window.apiFetch(`/ajax/task-evidences/${evidenceId}`, {
                method: 'DELETE',
            });
            if (ok) {
                window.notifyToast(data?.message || 'Foto bukti dihapus.', 'info');
                await this.fetchTasks(true);
            } else {
                window.notifyToast(data?.message || 'Gagal menghapus foto bukti.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat menghapus foto.', 'error');
        } finally {
            this.deletingEvidenceId = null;
        }
    },

    get draftBeforeCount() {
        return this.pairDrafts.filter(p => Boolean(p.beforeFile)).length;
    },

    get draftAfterCount() {
        return this.pairDrafts.filter(p => Boolean(p.afterFile)).length;
    },

    get hasDraftFiles() {
        return this.draftBeforeCount > 0 || this.draftAfterCount > 0;
    },

    get totalBeforeCount() {
        return (this.activeTask?.before_evidences?.length || 0) + this.draftBeforeCount;
    },

    get totalAfterCount() {
        return (this.activeTask?.after_evidences?.length || 0) + this.draftAfterCount;
    },

    get canSubmitActiveTask() {
        return Boolean(this.activeTask) && this.totalBeforeCount >= 1 && this.totalAfterCount >= 1;
    },

    getChecklistSummary(task) {
        const list = task?.checklists || [];
        const total = task?.checklist_summary?.total ?? list.length;
        const checked = task?.checklist_summary?.checked ?? list.filter(item => Boolean(item.is_checked)).length;
        const percent = total > 0 ? Math.round((checked / total) * 100) : 0;
        return { total, checked, percent };
    },

    get activeChecklistSummary() {
        return this.getChecklistSummary(this.activeTask);
    },

    get hasUncheckedActiveChecklists() {
        const list = this.activeTask?.checklists || [];
        return list.some(item => !item.is_checked);
    },

    async toggleChecklistItem(task, checklist) {
        if (!task || !checklist || this.togglingChecklistId === checklist.id) return;
        this.togglingChecklistId = checklist.id;
        try {
            const { ok, data } = await window.apiFetch(`/ajax/my-tasks/${task.id}/checklists/${checklist.id}/toggle`, {
                method: 'POST',
            });
            if (ok) {
                checklist.is_checked = data?.checklist?.is_checked !== undefined
                    ? Boolean(data.checklist.is_checked)
                    : !checklist.is_checked;
                if (data?.checklist?.checked_at !== undefined) {
                    checklist.checked_at = data.checklist.checked_at;
                }
                if (data?.checklist_summary) {
                    task.checklist_summary = data.checklist_summary;
                } else {
                    const list = task.checklists || [];
                    task.checklist_summary = {
                        total: list.length,
                        checked: list.filter(item => Boolean(item.is_checked)).length,
                    };
                }
            } else {
                window.notifyToast(data?.message || 'Gagal memperbarui status checklist.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat memperbarui checklist.', 'error');
        } finally {
            this.togglingChecklistId = null;
        }
    },

    async submitActiveTask() {
        if (!this.activeTask) return;
        if (!this.canSubmitActiveTask) {
            window.notifyToast('Wajib menyertakan minimal 1 foto Before dan 1 foto After.', 'warning');
            return;
        }

        this.submittingTask = true;
        try {
            if (this.hasDraftFiles) {
                const uploadedAll = await this.uploadAllDrafts();
                if (!uploadedAll) return;
            }

            const coords = await this.getOptionalGpsCoordinates(3000);
            const submitPayload = {
                notes: this.submitNotes?.trim() || null,
                ...(coords ? { latitude: coords.latitude, longitude: coords.longitude } : {}),
            };

            const { ok, data } = await window.apiFetch(`/ajax/my-tasks/${this.activeTask.id}/submit`, {
                method: 'POST',
                body: JSON.stringify(submitPayload),
            });

            if (ok) {
                window.notifyToast(data?.message || 'Tugas berhasil dikirim untuk approval atasan.', 'success');
                this.submitNotes = '';
                this.resetMaterialForm();
                this.clearAllDraftPreviews();
                await this.fetchTasks(true);
            } else {
                window.notifyToast(data?.message || 'Gagal mengirim tugas untuk approval.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat submit tugas.', 'error');
        } finally {
            this.submittingTask = false;
        }
    },

    openPreview(url, title, desc = '') {
        this.previewUrl = url;
        this.previewTitle = title;
        this.previewDesc = desc || '';
    },

    formatRupiah(amount) {
        const num = Number(amount || 0);
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number.isNaN(num) ? 0 : Math.round(num));
    },

    getMaterialSubtotal(mat) {
        if (!mat) return 0;
        if (mat.total_cost !== undefined && mat.total_cost !== null) {
            return Number(mat.total_cost) || 0;
        }
        return Math.round((Number(mat.quantity) || 0) * (Number(mat.unit_cost) || 0));
    },

    getTotalMaterialCost(task) {
        if (!task) return 0;
        if (task.total_material_cost !== undefined && task.total_material_cost !== null) {
            return Number(task.total_material_cost) || 0;
        }
        return (task.materials || []).reduce((sum, item) => sum + this.getMaterialSubtotal(item), 0);
    },

    resetMaterialForm() {
        this.materialForm = {
            name: '',
            quantity: 1,
            unit: 'pcs',
            unit_cost: 0,
            notes: '',
        };
        this.materialErrors = {};
    },

    async addMaterial() {
        if (!this.activeTask || this.addingMaterial) return;
        this.materialErrors = {};

        const name = (this.materialForm.name || '').trim();
        if (!name) {
            this.materialErrors = { name: ['Nama material / jasa wajib diisi.'] };
            return;
        }

        const quantity = Number(this.materialForm.quantity);
        if (Number.isNaN(quantity) || quantity <= 0) {
            this.materialErrors = { quantity: ['Qty harus lebih dari 0.'] };
            return;
        }

        const unitCost = Number(this.materialForm.unit_cost || 0);
        if (Number.isNaN(unitCost) || unitCost < 0) {
            this.materialErrors = { unit_cost: ['Harga satuan tidak boleh negatif.'] };
            return;
        }

        this.addingMaterial = true;
        try {
            const payload = {
                name,
                quantity,
                unit: this.materialForm.unit || 'pcs',
                unit_cost: Math.round(unitCost),
                notes: (this.materialForm.notes || '').trim() || null,
            };

            const { ok, status, data } = await window.apiFetch(`/ajax/tasks/${this.activeTask.id}/materials`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            if (ok) {
                if (!Array.isArray(this.activeTask.materials)) {
                    this.activeTask.materials = [];
                }
                if (data?.material) {
                    this.activeTask.materials.push(data.material);
                }
                if (data?.total_material_cost !== undefined) {
                    this.activeTask.total_material_cost = Number(data.total_material_cost);
                } else {
                    this.activeTask.total_material_cost = (this.activeTask.materials || []).reduce(
                        (sum, item) => sum + this.getMaterialSubtotal(item),
                        0
                    );
                }
                this.resetMaterialForm();
                window.notifyToast(data?.message || 'Material berhasil ditambahkan.', 'success');
                if (!data?.material) {
                    await this.fetchTasks(true);
                }
            } else if (status === 422) {
                this.materialErrors = data?.errors || {};
                window.notifyToast(data?.message || 'Periksa kembali input material.', 'warning');
            } else {
                window.notifyToast(data?.message || 'Gagal menambahkan material.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat menambahkan material.', 'error');
        } finally {
            this.addingMaterial = false;
        }
    },

    async deleteMaterial(materialId) {
        if (!this.activeTask || !materialId || this.deletingMaterialId) return;
        this.deletingMaterialId = materialId;
        try {
            const { ok, data } = await window.apiFetch(`/ajax/tasks/${this.activeTask.id}/materials/${materialId}`, {
                method: 'DELETE',
            });

            if (ok) {
                this.activeTask.materials = (this.activeTask.materials || []).filter(m => m.id !== materialId);
                if (data?.total_material_cost !== undefined) {
                    this.activeTask.total_material_cost = Number(data.total_material_cost);
                } else {
                    this.activeTask.total_material_cost = (this.activeTask.materials || []).reduce(
                        (sum, item) => sum + this.getMaterialSubtotal(item),
                        0
                    );
                }
                window.notifyToast(data?.message || 'Material berhasil dihapus.', 'success');
            } else {
                window.notifyToast(data?.message || 'Gagal menghapus material.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat menghapus material.', 'error');
        } finally {
            this.deletingMaterialId = null;
        }
    },
}));

/**
 * Komponen Alpine.js untuk Halaman Antrean Approval Atasan (/approvals).
 */
Alpine.data('approvalQueue', (initialTasks = []) => ({
    tasks: Array.isArray(initialTasks) ? initialTasks : [],
    approvingId: null,
    rejectModalOpen: false,
    rejectTarget: null,
    rejectionReason: '',
    rejectError: '',
    rejectSubmitting: false,

    previewUrl: null,
    previewTitle: '',
    previewDesc: '',

    formatTimeWib(isoString) {
        if (!isoString) return '-';
        const d = new Date(isoString);
        if (Number.isNaN(d.getTime())) return '-';
        return d.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Asia/Jakarta',
        }) + ' WIB';
    },

    formatDateTimeWib(isoString) {
        if (!isoString) return '-';
        const d = new Date(isoString);
        if (Number.isNaN(d.getTime())) return '-';
        return d.toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Asia/Jakarta',
        }) + ' WIB';
    },

    getActualMinutes(task) {
        if (typeof task.actual_duration_minutes === 'number') {
            return task.actual_duration_minutes;
        }
        if (task.started_at && task.submitted_at) {
            const diff = Math.round((Date.parse(task.submitted_at) - Date.parse(task.started_at)) / 60000);
            return Math.max(0, diff);
        }
        return null;
    },

    getInitials(name) {
        if (!name) return 'GA';
        const parts = name.trim().split(/\s+/);
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    },

    formatDateDayLabel(dateStr) {
        if (!dateStr) return '-';
        const parsed = new Date(`${String(dateStr).slice(0, 10)}T00:00:00`);
        if (Number.isNaN(parsed.getTime())) return dateStr;
        return parsed.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    },

    getWorkloadBarSegments(mp) {
        const capacity = Math.max(1, Number(mp?.workload?.capacity_minutes || 480));
        const active = Number(mp?.workload?.active_minutes || 0);
        const pending = Number(mp?.workload?.pending_minutes || 0);
        const completed = Number(mp?.workload?.completed_minutes || 0);
        const total = active + pending + completed;
        const scale = total > capacity ? (100 / total) : (100 / capacity);

        return {
            active: Math.round(active * scale * 10) / 10,
            pending: Math.round(pending * scale * 10) / 10,
            completed: Math.round(completed * scale * 10) / 10,
        };
    },

    openPreview(url, title, desc = '') {
        this.previewUrl = url;
        this.previewTitle = title;
        this.previewDesc = desc || '';
    },

    formatRupiah(amount) {
        const num = Number(amount || 0);
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Number.isNaN(num) ? 0 : Math.round(num));
    },

    getMaterialSubtotal(mat) {
        if (!mat) return 0;
        if (mat.total_cost !== undefined && mat.total_cost !== null) {
            return Number(mat.total_cost) || 0;
        }
        return Math.round((Number(mat.quantity) || 0) * (Number(mat.unit_cost) || 0));
    },

    getTotalMaterialCost(task) {
        if (!task) return 0;
        if (task.total_material_cost !== undefined && task.total_material_cost !== null) {
            return Number(task.total_material_cost) || 0;
        }
        return (task.materials || []).reduce((sum, item) => sum + this.getMaterialSubtotal(item), 0);
    },

    getEvidencePairs(task) {
        return window.buildChecklistEvidencePairs(task, 'Perbandingan');
    },

    async approveTask(task) {
        if (!window.confirm(`Setujui tugas "${task.title}" sebagai Selesai?`)) return;

        this.approvingId = task.id;
        try {
            const { ok, data } = await window.apiFetch(`/ajax/approvals/${task.id}/approve`, {
                method: 'POST',
                body: JSON.stringify({}),
            });

            if (ok) {
                window.notifyToast(data?.message || 'Tugas disetujui dan ditandai selesai.', 'success');
                this.tasks = this.tasks.filter(t => t.id !== task.id);
            } else {
                window.notifyToast(data?.message || 'Gagal menyetujui tugas.', 'error');
            }
        } catch {
            window.notifyToast('Terjadi kesalahan jaringan saat menyetujui tugas.', 'error');
        } finally {
            this.approvingId = null;
        }
    },

    openRejectModal(task) {
        this.rejectTarget = task;
        this.rejectionReason = '';
        this.rejectError = '';
        this.rejectModalOpen = true;
    },

    async submitReject() {
        if (!this.rejectTarget) return;
        const reason = this.rejectionReason.trim();
        if (reason.length < 5) {
            this.rejectError = 'Alasan perbaikan wajib diisi minimal 5 karakter.';
            return;
        }

        this.rejectSubmitting = true;
        this.rejectError = '';
        try {
            const { ok, status, data } = await window.apiFetch(`/ajax/approvals/${this.rejectTarget.id}/reject`, {
                method: 'POST',
                body: JSON.stringify({ rejection_reason: reason }),
            });

            if (ok) {
                window.notifyToast(data?.message || 'Tugas dikembalikan ke staff untuk perbaikan.', 'info');
                const targetId = this.rejectTarget.id;
                this.tasks = this.tasks.filter(t => t.id !== targetId);
                this.rejectModalOpen = false;
                this.rejectTarget = null;
            } else if (status === 422 && data?.errors?.rejection_reason) {
                this.rejectError = data.errors.rejection_reason[0];
            } else {
                this.rejectError = data?.message || 'Gagal mengembalikan tugas.';
            }
        } catch {
            this.rejectError = 'Terjadi kesalahan jaringan saat mengirim penolakan.';
        } finally {
            this.rejectSubmitting = false;
        }
    },
}));

/**
 * Komponen Alpine.js untuk Pusat Notifikasi In-App di Topbar.
 */
Alpine.data('notificationBell', () => ({
    open: false,
    isLoading: false,
    markingAll: false,
    unreadCount: 0,
    notifications: [],
    _pollTimer: null,

    init() {
        this.fetchNotifications(true);
        this._pollTimer = setInterval(() => {
            this.fetchNotifications(true);
        }, 30000);
    },

    destroy() {
        if (this._pollTimer) clearInterval(this._pollTimer);
    },

    toggleDropdown() {
        this.open = !this.open;
        if (this.open) {
            this.fetchNotifications(true);
        }
    },

    async fetchNotifications(silent = false) {
        if (!silent) this.isLoading = true;
        try {
            const { ok, data } = await window.apiFetch('/ajax/notifications');
            if (ok && data) {
                const list = Array.isArray(data.notifications)
                    ? data.notifications
                    : (Array.isArray(data.items) ? data.items : []);
                this.notifications = list.slice(0, 15);
                this.unreadCount = Number(data.unread_count ?? 0);
            }
        } catch {
            // Abaikan error jaringan pada polling ringan
        } finally {
            this.isLoading = false;
        }
    },

    isUnread(item) {
        return !(item?.is_read || item?.read_at);
    },

    async markAllAsRead() {
        if (this.markingAll || this.unreadCount <= 0) return;
        this.markingAll = true;
        try {
            const { ok } = await window.apiFetch('/ajax/notifications/read-all', {
                method: 'POST',
                body: JSON.stringify({}),
            });
            if (ok) {
                this.unreadCount = 0;
                this.notifications = this.notifications.map((item) => ({
                    ...item,
                    is_read: true,
                    read_at: item.read_at || new Date().toISOString(),
                }));
            }
        } catch {
            window.notifyToast('Gagal menandai notifikasi sebagai dibaca.', 'error');
        } finally {
            this.markingAll = false;
        }
    },

    async handleNotificationClick(item) {
        if (!item) return;
        if (this.isUnread(item)) {
            item.is_read = true;
            this.unreadCount = Math.max(0, this.unreadCount - 1);
            try {
                await window.apiFetch(`/ajax/notifications/${item.id}/read`, {
                    method: 'POST',
                    body: JSON.stringify({}),
                });
            } catch {
                // Tetap lanjutkan navigasi
            }
        }

        if (item.url) {
            window.location.href = item.url;
        } else {
            this.open = false;
        }
    },
}));

Alpine.start();
