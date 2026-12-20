/* =====================================================
SIDEBAR
===================================================== */
const sidebar = document.getElementById("sidebar");
const sidebarToggle = document.getElementById("sidebarToggle");
const sidebarClose = document.getElementById("sidebarClose");
const sidebarOverlay = document.getElementById("sidebarOverlay");

if (sidebarToggle) {
    sidebarToggle.addEventListener("click", function () {
        sidebar.classList.add("open");
        sidebarOverlay.classList.add("show");
    });
}

if (sidebarClose) {
    sidebarClose.addEventListener("click", function () {
        sidebar.classList.remove("open");
        sidebarOverlay.classList.remove("show");
    });
}

if (sidebarOverlay) {
    sidebarOverlay.addEventListener("click", function () {
        sidebar.classList.remove("open");
        sidebarOverlay.classList.remove("show");
    });
}

/* =====================================================
    DARK MODE & CHARTS INITIALIZATION
===================================================== */
const themeToggle = document.getElementById("themeToggle");
const themeIcon = document.getElementById("themeIcon");
let bookingChart, donutChart;
let donutHasData = false;
const chartNumberFmt = new Intl.NumberFormat("id-ID");

// Fungsi untuk mendapatkan warna berdasarkan tema saat ini
function getChartColors() {
    const isDark = document.body.classList.contains("dark");
    return {
        textColor: isDark ? "#9ca3af" : "#6b7280",
        gridColor: isDark ? "#293241" : "#e5e7eb",
        regulerBar: isDark ? "#e2e8f0" : "#172033",
        regulerBarHover: isDark ? "#ffffff" : "#25334d",
        eventBar: isDark ? "#fbbf24" : "#d97706",
        eventBarHover: isDark ? "#fcd34d" : "#b45309",
        success: isDark ? "#4ade80" : "#15803d",
        warning: isDark ? "#fbbf24" : "#d97706",
        danger: isDark ? "#f87171" : "#d71920",
        emptyRing: isDark ? "#293241" : "#e5e7eb",
        donutBg: isDark ? "#18202d" : "#ffffff",
        tooltipBg: isDark ? "#0f172a" : "#172033",
        tooltipText: "#f8fafc",
        tooltipBorder: isDark ? "#334155" : "#172033",
    };
}

// Inisialisasi Chart.js
// SIGORAY_DASHBOARD_BINDINGS_V1: data dibaca dari Blade; halaman lain aman.
function initCharts() {
    if (typeof Chart === "undefined") return;

    const dashboard = window.SIGORAY_DASHBOARD || {};
    const booking = dashboard.booking || {};
    const payment = dashboard.payment || {};
    const colors = getChartColors();

    // 1. Bar Chart (Grafik Pemesanan)
    const ctxBooking = document.getElementById("bookingChart");
    if (ctxBooking) {
        bookingChart = new Chart(ctxBooking, {
            type: "bar",
            data: {
                labels: booking.labels || [
                    "Jan",
                    "Feb",
                    "Mar",
                    "Apr",
                    "Mei",
                    "Jun",
                    "Jul",
                    "Agu",
                    "Sep",
                    "Okt",
                    "Nov",
                    "Des",
                ],
                datasets: [
                    {
                        label: "Reguler",
                        data: booking.regular || Array(12).fill(0),
                        backgroundColor: colors.regulerBar,
                        hoverBackgroundColor: colors.regulerBarHover,
                        borderRadius: {
                            topLeft: 6,
                            topRight: 6,
                            bottomLeft: 0,
                            bottomRight: 0,
                        },
                        borderSkipped: "bottom",
                        maxBarThickness: 22,
                        barPercentage: 0.78,
                        categoryPercentage: 0.68,
                    },
                    {
                        label: "Event",
                        data: booking.event || Array(12).fill(0),
                        backgroundColor: colors.eventBar,
                        hoverBackgroundColor: colors.eventBarHover,
                        borderRadius: {
                            topLeft: 6,
                            topRight: 6,
                            bottomLeft: 0,
                            bottomRight: 0,
                        },
                        borderSkipped: "bottom",
                        maxBarThickness: 22,
                        barPercentage: 0.78,
                        categoryPercentage: 0.68,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: "index",
                    intersect: false,
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: colors.tooltipBg,
                        titleColor: colors.tooltipText,
                        bodyColor: colors.tooltipText,
                        borderColor: colors.tooltipBorder,
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: true,
                        callbacks: {
                            label: (ctx) =>
                                ` ${ctx.dataset.label}: ${chartNumberFmt.format(ctx.parsed.y ?? 0)} pemesanan`,
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grace: "10%",
                        grid: { color: colors.gridColor },
                        ticks: {
                            color: colors.textColor,
                            precision: 0,
                        },
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: colors.textColor },
                    },
                },
            },
        });

        // Legend interaktif untuk toggle batang Reguler / Event
        document
            .querySelectorAll(".chart-legend-custom [data-dataset-index]")
            .forEach((btn) => {
                btn.addEventListener("click", () => {
                    if (!bookingChart) return;
                    const idx = Number(btn.dataset.datasetIndex);
                    const isVisible = bookingChart.isDatasetVisible(idx);
                    bookingChart.setDatasetVisibility(idx, !isVisible);
                    btn.classList.toggle("is-muted", isVisible);
                    btn.setAttribute("aria-pressed", String(!isVisible));
                    bookingChart.update();
                });
            });
    }

    // 2. Donut Chart (Status Pembayaran)
    const ctxDonut = document.getElementById("paymentChart");
    if (ctxDonut) {
        const successCount = Number(payment.success || 0);
        const pendingCount = Number(payment.pending || 0);
        const failedCount = Number(payment.failed || 0);
        const total = successCount + pendingCount + failedCount;
        donutHasData = total > 0;

        donutChart = new Chart(ctxDonut, {
            type: "doughnut",
            data: {
                labels: donutHasData
                    ? ["Selesai", "Menunggu", "Gagal / Batal"]
                    : ["Belum ada data"],
                datasets: [
                    {
                        data: donutHasData
                            ? [successCount, pendingCount, failedCount]
                            : [1],
                        backgroundColor: donutHasData
                            ? [colors.success, colors.warning, colors.danger]
                            : [colors.emptyRing],
                        borderWidth: donutHasData ? 3 : 0,
                        borderColor: colors.donutBg,
                        hoverOffset: donutHasData ? 4 : 0,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "72%",
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        enabled: donutHasData,
                        backgroundColor: colors.tooltipBg,
                        titleColor: colors.tooltipText,
                        bodyColor: colors.tooltipText,
                        borderColor: colors.tooltipBorder,
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: (ctx) => {
                                const val = Number(ctx.parsed || 0);
                                const pct =
                                    total > 0
                                        ? Math.round((val / total) * 100)
                                        : 0;
                                return ` ${ctx.label}: ${chartNumberFmt.format(val)} (${pct}%)`;
                            },
                        },
                    },
                },
            },
        });
    }
}

// Update konfigurasi warna chart saat tema berganti
function updateChartsTheme() {
    const colors = getChartColors();

    if (bookingChart) {
        bookingChart.data.datasets[0].backgroundColor = colors.regulerBar;
        bookingChart.data.datasets[0].hoverBackgroundColor =
            colors.regulerBarHover;
        bookingChart.data.datasets[1].backgroundColor = colors.eventBar;
        bookingChart.data.datasets[1].hoverBackgroundColor =
            colors.eventBarHover;

        bookingChart.options.scales.y.grid.color = colors.gridColor;
        bookingChart.options.scales.y.ticks.color = colors.textColor;
        bookingChart.options.scales.x.ticks.color = colors.textColor;
        bookingChart.options.plugins.tooltip.backgroundColor = colors.tooltipBg;
        bookingChart.options.plugins.tooltip.borderColor = colors.tooltipBorder;
        bookingChart.update();
    }

    if (donutChart) {
        donutChart.data.datasets[0].borderColor = colors.donutBg;
        donutChart.data.datasets[0].backgroundColor = donutHasData
            ? [colors.success, colors.warning, colors.danger]
            : [colors.emptyRing];
        donutChart.options.plugins.tooltip.backgroundColor = colors.tooltipBg;
        donutChart.options.plugins.tooltip.borderColor = colors.tooltipBorder;
        donutChart.update();
    }
}

// Cek Local Storage untuk Theme saat pertama load
const savedTheme = localStorage.getItem("sigoray-theme");
if (savedTheme === "dark") {
    document.documentElement.classList.add("dark");
    document.body.classList.add("dark");
    if (themeIcon) themeIcon.textContent = "light_mode";
}

// Jalankan Chart setelah DOM siap
document.addEventListener("DOMContentLoaded", initCharts);

// Toggle Event
if (themeToggle) {
    themeToggle.addEventListener("click", function () {
        document.body.classList.toggle("dark");
        const isDark = document.body.classList.contains("dark");
        document.documentElement.classList.toggle("dark", isDark);

        if (isDark) {
            localStorage.setItem("sigoray-theme", "dark");
            themeIcon.textContent = "light_mode";
        } else {
            localStorage.setItem("sigoray-theme", "light");
            themeIcon.textContent = "dark_mode";
        }

        // Panggil fungsi update chart agar warnanya selaras
        updateChartsTheme();
    });
}

/* TIKET REGULER — popup detail dan navigasi halaman Atur Slot */
/* =====================================================
   TIKET REGULER — TAHAP 1: POPUP DETAIL SLOT
   Ganti blok JavaScript Tiket Reguler lama dengan blok ini.
===================================================== */
document.addEventListener("DOMContentLoaded", () => {
    const calendarGrid = document.querySelector(".regular-calendar-grid");
    const modal = document.getElementById("regularDetailModal");

    if (!calendarGrid || !modal) return;

    const dateLabel = document.getElementById("regularDetailDate");
    const sessionCount = document.getElementById("regularDetailSessionCount");
    const quotaTotal = document.getElementById("regularDetailQuota");
    const usedTotal = document.getElementById("regularDetailUsed");
    const percentageLabel = document.getElementById("regularDetailPercentage");
    const progressBar = document.getElementById("regularDetailProgressBar");
    const remainingLabel = document.getElementById("regularDetailRemaining");
    const sessionList = document.getElementById("regularDetailSessionList");
    const eventWarning = document.getElementById("regularDetailEventWarning");
    const eventSection = document.getElementById("regularDetailEventSection");
    const eventList = document.getElementById("regularDetailEventList");
    const configureButton = document.getElementById("regularDetailConfigure");
    const closeButtons = [
        document.getElementById("closeRegularDetailModal"),
        document.getElementById("closeRegularDetailFooter"),
    ].filter(Boolean);

    const numberFormatter = new Intl.NumberFormat("id-ID");
    let lastTrigger = null;
    let activeDate = null;

    const toNumber = (value) => {
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : 0;
    };

    const parseArray = (value, attributeName) => {
        try {
            const parsed = JSON.parse(value || "[]");
            return Array.isArray(parsed) ? parsed : [];
        } catch (error) {
            console.error(`Gagal membaca ${attributeName} kalender:`, error);
            return [];
        }
    };

    const makeElement = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined && text !== null)
            element.textContent = String(text);
        return element;
    };

    const getSessionStatus = (session) => {
        if ((session.status || "active") === "inactive") {
            return { label: "Nonaktif", className: "is-inactive" };
        }

        const quota = toNumber(session.quota);
        const used = toNumber(session.used);
        const remaining = Math.max(quota - used, 0);

        if (remaining <= 0) return { label: "Habis", className: "is-full" };
        if (quota > 0 && used / quota >= 0.8) {
            return { label: "Hampir habis", className: "is-warning" };
        }
        return { label: "Aktif", className: "is-active" };
    };

    const renderSessions = (sessions) => {
        sessionList.replaceChildren();

        if (sessions.length === 0) {
            sessionList.appendChild(
                makeElement(
                    "div",
                    "regular-detail-empty",
                    "Belum ada sesi reguler yang dikonfigurasi pada tanggal ini.",
                ),
            );
            return;
        }

        // urutan session_number (urutan penambahan), bukan urutan jam.
        const orderedSessions = [...sessions].sort(
            (a, b) => toNumber(a.session_number) - toNumber(b.session_number),
        );

        orderedSessions.forEach((session, index) => {
            const quota = toNumber(session.quota);
            const used = toNumber(session.used);
            const remaining = Math.max(quota - used, 0);
            const status = getSessionStatus(session);
            const card = makeElement(
                "article",
                `regular-detail-session-item ${status.className}`,
            );
            const info = makeElement("div", "regular-detail-session-info");
            const heading = makeElement(
                "div",
                "regular-detail-session-heading",
            );
            const title = makeElement(
                "strong",
                "",
                `Sesi ${session.session_number ?? index + 1}`,
            );
            const badge = makeElement(
                "span",
                `regular-detail-status ${status.className}`,
                status.label,
            );
            const time = makeElement(
                "span",
                "regular-detail-session-time",
                `${session.start_time || "--:--"}–${session.end_time || "--:--"} WIB`,
            );
            const stats = makeElement(
                "small",
                "regular-detail-session-stats",
                `Terjual ${numberFormatter.format(used)} · Kuota ${numberFormatter.format(quota)} · Tersisa ${numberFormatter.format(remaining)}`,
            );

            heading.append(title, badge);
            info.append(heading, time, stats);
            card.appendChild(info);
            sessionList.appendChild(card);
        });
    };

    const appendEventInfo = (container, label, value) => {
        const item = makeElement("div", "regular-detail-event-info");
        item.append(
            makeElement("span", "regular-detail-event-label", label),
            makeElement(
                "strong",
                "regular-detail-event-value",
                value !== undefined && value !== null && value !== ""
                    ? value
                    : "Belum tersedia",
            ),
        );
        container.appendChild(item);
    };

    const renderEvents = (events) => {
        eventList.replaceChildren();
        eventSection.hidden = events.length === 0;
        eventWarning.hidden = events.length === 0;

        events.forEach((event, index) => {
            const card = makeElement("article", "regular-detail-event-card");
            const name =
                event.nama_event ||
                event.name ||
                event.judul ||
                `Event ${index + 1}`;
            card.appendChild(makeElement("h4", "", name));

            if (event.deskripsi || event.description) {
                card.appendChild(
                    makeElement(
                        "p",
                        "regular-detail-event-description",
                        event.deskripsi || event.description,
                    ),
                );
            }

            const grid = makeElement("div", "regular-detail-event-grid");
            const start = event.jam_mulai || event.start_time;
            const end = event.jam_selesai || event.end_time;
            appendEventInfo(
                grid,
                "Waktu pelaksanaan",
                start
                    ? `${start} – ${end || "Belum tersedia"}`
                    : "Belum tersedia",
            );

            const tariff = event.tariff;
            appendEventInfo(
                grid,
                "Tarif event",
                tariff !== undefined && tariff !== null && tariff !== ""
                    ? `Rp ${numberFormatter.format(toNumber(tariff))}`
                    : "Belum diatur",
            );
            appendEventInfo(grid, "Kuota event", event.kuota ?? event.quota);
            appendEventInfo(grid, "Tiket terjual", event.terjual ?? event.sold);

            const status =
                event.status_label || event.status || "Status belum tersedia";
            card.append(
                grid,
                makeElement("span", "regular-detail-event-status", status),
            );
            eventList.appendChild(card);
        });
    };

    const openModal = (trigger) => {
        const date = trigger.dataset.date;
        if (!date) return;

        const slots = parseArray(trigger.dataset.slots, "data-slots");
        const events = parseArray(trigger.dataset.events, "data-events");
        const hasEvent = trigger.dataset.hasEvent === "1" || events.length > 0;
        activeDate = date;

        if (configureButton) {
            configureButton.disabled = hasEvent;
            configureButton.title = hasEvent
                ? "Tanggal Event tidak menyediakan pengaturan tiket reguler."
                : "Buka halaman pengaturan sesi dan tarif untuk tanggal ini.";
        }

        const totalQuota = slots.reduce(
            (sum, item) => sum + toNumber(item.quota),
            0,
        );
        const totalUsed = slots.reduce(
            (sum, item) => sum + toNumber(item.used),
            0,
        );
        const totalRemaining = Math.max(totalQuota - totalUsed, 0);
        const percentage =
            totalQuota > 0
                ? Math.min(Math.round((totalUsed / totalQuota) * 100), 100)
                : 0;

        dateLabel.textContent = trigger.dataset.dateLabel || date;
        sessionCount.textContent = numberFormatter.format(slots.length);
        quotaTotal.textContent = numberFormatter.format(totalQuota);
        usedTotal.textContent = numberFormatter.format(totalUsed);
        percentageLabel.textContent = `${percentage}%`;
        progressBar.style.width = `${percentage}%`;
        remainingLabel.textContent = `Sisa kuota: ${numberFormatter.format(totalRemaining)}`;

        renderSessions(slots);
        renderEvents(events);

        // Event menutup seluruh penjualan reguler pada tanggal tersebut.
        if (hasEvent && events.length === 0) {
            eventWarning.hidden = false;
        }

        modal.classList.add("is-visible");
        modal.setAttribute("aria-hidden", "false");
        document.body.classList.add("regular-modal-open");
        lastTrigger = trigger;
        document.getElementById("closeRegularDetailModal")?.focus();
    };

    const closeModal = () => {
        modal.classList.remove("is-visible");
        modal.setAttribute("aria-hidden", "true");
        document.body.classList.remove("regular-modal-open");
        lastTrigger?.focus();
    };

    calendarGrid.addEventListener("click", (event) => {
        const day = event.target.closest(".regular-calendar-day");
        if (!day || !calendarGrid.contains(day)) return;

        event.preventDefault();
        calendarGrid
            .querySelectorAll(".regular-calendar-day.is-selected")
            .forEach((item) => {
                item.classList.remove("is-selected");
                item.removeAttribute("aria-current");
            });
        day.classList.add("is-selected");
        day.setAttribute("aria-current", "date");
        openModal(day);
    });

    configureButton?.addEventListener("click", () => {
        if (!activeDate || configureButton.disabled) return;
        const template = configureButton.dataset.routeTemplate || "";
        if (!template.includes("__DATE__")) return;
        window.location.assign(
            template.replace("__DATE__", encodeURIComponent(activeDate)),
        );
    });

    closeButtons.forEach((button) =>
        button.addEventListener("click", closeModal),
    );

    modal.addEventListener("click", (event) => {
        if (event.target === modal) closeModal();
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && modal.classList.contains("is-visible")) {
            closeModal();
        }
    });
});

/* =====================================================
   SI-GORAY — HALAMAN ATUR SLOT REGULER
   Tambahkan blok ini ke resources/js/admin.js.
===================================================== */
document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("regularConfigurationForm");
    const sessionList = document.getElementById("regularConfigSessionList");
    const addButton = document.getElementById("addRegularSession");

    if (!form || !sessionList || !addButton) return;

    let nextIndex = sessionList.querySelectorAll("[data-session-card]").length;
    const numberFormatter = new Intl.NumberFormat("id-ID");

    const timeToMinutes = (value) => {
        if (!/^\d{2}:\d{2}$/.test(value || "")) return null;
        const [hours, minutes] = value.split(":").map(Number);
        return hours * 60 + minutes;
    };

    const minutesToTime = (value) => {
        if (value < 0 || value >= 24 * 60) return "";
        const hours = Math.floor(value / 60)
            .toString()
            .padStart(2, "0");
        const minutes = (value % 60).toString().padStart(2, "0");
        return `${hours}:${minutes}`;
    };

    const getNextSessionTime = () => {
        const endInputs = [
            ...sessionList.querySelectorAll('input[name$="[end_time]"]'),
        ];
        const latestEnd = endInputs
            .map((input) => timeToMinutes(input.value))
            .filter((value) => value !== null)
            .reduce((max, value) => Math.max(max, value), 20 * 60);

        const start = latestEnd;
        const end = latestEnd + 120;
        return {
            start: minutesToTime(start),
            end: minutesToTime(end),
        };
    };

    const getNextSessionNumber = () => {
        const numbers = [
            ...sessionList.querySelectorAll("[data-session-number]"),
        ].map((input) => Number(input.value) || 0);
        return Math.max(0, ...numbers) + 1;
    };

    const createSessionCard = ({ index, number, start, end }) => {
        const card = document.createElement("article");
        card.className = "regular-config-session-card is-new-session";
        card.dataset.sessionCard = "";

        card.innerHTML = `
            <div class="regular-config-session-card-header">
                <div>
                    <span class="regular-config-session-kicker">SESI ${number}</span>
                    <h3 data-session-title>Sesi tambahan</h3>
                </div>
                <span class="regular-config-session-used">
                    <span class="material-symbols-rounded">confirmation_number</span>
                    Terpakai: ${numberFormatter.format(0)}
                </span>
            </div>

            <input type="hidden" name="sessions[${index}][id]" value="">
            <input type="hidden" name="sessions[${index}][is_new]" value="1">
            <input type="hidden" name="sessions[${index}][session_number]" value="${number}" data-session-number>
            <input type="hidden" value="0" data-session-used>

            <div class="regular-config-session-fields">
                <div class="regular-config-field">
                    <label for="session_${index}_start">Jam Mulai</label>
                    <input type="time" id="session_${index}_start"
                        name="sessions[${index}][start_time]" value="${start}" required>
                </div>
                <div class="regular-config-field">
                    <label for="session_${index}_end">Jam Selesai</label>
                    <input type="time" id="session_${index}_end"
                        name="sessions[${index}][end_time]" value="${end}" required>
                </div>
                <div class="regular-config-field">
                    <label for="session_${index}_quota">Kuota Sesi</label>
                    <input type="number" id="session_${index}_quota"
                        name="sessions[${index}][quota]" min="0" value="" placeholder="Masukkan kuota" required>
                    <small>Kuota diisi oleh admin.</small>
                </div>
                <div class="regular-config-field">
                    <label for="session_${index}_status">Status Sesi</label>
                    <select id="session_${index}_status" name="sessions[${index}][status]" required>
                        <option value="active" selected>Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
            </div>
        `;

        return card;
    };

    addButton.addEventListener("click", () => {
        const number = getNextSessionNumber();
        const times = getNextSessionTime();
        const card = createSessionCard({
            index: nextIndex,
            number,
            start: times.start,
            end: times.end,
        });

        sessionList.appendChild(card);
        nextIndex += 1;
        card.scrollIntoView({ behavior: "smooth", block: "nearest" });
        card.querySelector('input[type="time"]')?.focus({
            preventScroll: true,
        });
    });

    // Mencegah kuota sesi yang sudah terpakai diturunkan dari sisi browser.
    sessionList.addEventListener("input", (event) => {
        const quotaInput = event.target.closest('input[name$="[quota]"]');
        if (!quotaInput) return;

        const card = quotaInput.closest("[data-session-card]");
        const usedInput = card?.querySelector("[data-session-used]");
        if (!usedInput) return;

        const used = Number(usedInput.value) || 0;
        quotaInput.min = String(used);
    });

    form.addEventListener("submit", (event) => {
        const cards = [...sessionList.querySelectorAll("[data-session-card]")];
        if (cards.length === 0) {
            event.preventDefault();
            window.alert("Minimal harus ada satu sesi reguler.");
            return;
        }

        const intervals = cards
            .map((card) => ({
                start:
                    card.querySelector('input[name$="[start_time]"]')?.value ||
                    "",
                end:
                    card.querySelector('input[name$="[end_time]"]')?.value ||
                    "",
            }))
            .sort((a, b) => a.start.localeCompare(b.start));

        for (let index = 0; index < intervals.length; index += 1) {
            const current = intervals[index];
            if (
                !current.start ||
                !current.end ||
                current.end <= current.start
            ) {
                event.preventDefault();
                window.alert(
                    "Periksa jam mulai dan jam selesai. Jam selesai harus setelah jam mulai.",
                );
                return;
            }
            if (index > 0 && current.start < intervals[index - 1].end) {
                event.preventDefault();
                window.alert(
                    "Terdapat sesi dengan jadwal yang saling bertumpuk. Periksa kembali jam setiap sesi.",
                );
                return;
            }
        }
    });
});

// FITUR EVENT (KONFIFMASI HAPUS)
document.addEventListener("DOMContentLoaded", function () {
    const modal = document.getElementById("eventDeleteModal");
    if (!modal) return;

    const nameEl = modal.querySelector("[data-event-delete-name]");
    const confirmBtn = modal.querySelector("[data-event-delete-confirm]");
    const confirmLabel = modal.querySelector("[data-event-delete-label]");
    const cancelBtn = modal.querySelector(".event-modal-btn-cancel");
    let activeForm = null;
    let lastTrigger = null;

    function resetConfirm() {
        confirmBtn.disabled = false;
        confirmLabel.textContent = "Ya, Hapus";
    }

    function openModal(form) {
        activeForm = form;
        lastTrigger = form.querySelector("button");
        nameEl.textContent = '"' + (form.dataset.eventName || "") + '"';
        resetConfirm();
        modal.hidden = false;
        requestAnimationFrame(function () {
            modal.classList.add("is-open");
        });
        document.body.style.overflow = "hidden";
        cancelBtn.focus();
    }

    function closeModal() {
        if (confirmBtn.disabled) return; // sedang proses hapus
        modal.classList.remove("is-open");
        document.body.style.overflow = "";
        setTimeout(function () {
            modal.hidden = true;
        }, 150);
        activeForm = null;
        if (lastTrigger) lastTrigger.focus();
    }

    document.querySelectorAll(".js-event-delete-form").forEach(function (form) {
        form.addEventListener("submit", function (e) {
            e.preventDefault();
            openModal(form);
        });
    });

    modal.querySelectorAll("[data-event-delete-cancel]").forEach(function (el) {
        el.addEventListener("click", closeModal);
    });

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && !modal.hidden) closeModal();
    });

    confirmBtn.addEventListener("click", function () {
        if (!activeForm) return;
        confirmBtn.disabled = true;
        confirmLabel.textContent = "Menghapus...";
        activeForm.submit(); // submit() tidak memicu event submit, jadi modal tidak terbuka lagi
    });

    // Pulihkan tombol jika pengguna kembali lewat tombol Back browser.
    window.addEventListener("pageshow", function () {
        resetConfirm();
        modal.classList.remove("is-open");
        modal.hidden = true;
        document.body.style.overflow = "";
    });
});

// SEARCH USER

document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("userSearch");
    const tableBody = document.getElementById("userTableBody");

    if (!searchInput || !tableBody) {
        return;
    }

    searchInput.addEventListener("input", function () {
        const keyword = this.value.toLowerCase().trim();
        const rows = tableBody.querySelectorAll("tr");

        rows.forEach(function (row) {
            const text = row.textContent.toLowerCase();

            if (text.includes(keyword)) {
                row.style.display = "";
            } else {
                row.style.display = "none";
            }
        });
    });
});

/* =========================================================
   MAJA-TIX — KELOLA PETUGAS GERBANG (BACKEND LARAVEL)
   Memakai markup/modal/CSS asli. Data disimpan lewat route admin.
========================================================= */
(() => {
    function initOfficerPage() {
        const page = document.getElementById("officerPage");
        const modal = document.getElementById("officerModal");
        const editModal = document.getElementById("officerEditModal");
        const tableBody = document.getElementById("officerTableBody");

        // Script khusus halaman petugas; halaman admin lain tidak terpengaruh.
        if (!page || !modal || !editModal || !tableBody) return;

        const openButton = document.getElementById("openOfficerModal");
        const closeButton = document.getElementById("closeOfficerModal");
        const cancelButton = document.getElementById("cancelOfficerModal");
        const saveCreateButton = document.getElementById("saveOfficerCreate");
        const closeEditButton = document.getElementById(
            "closeOfficerEditModal",
        );
        const cancelEditButton = document.getElementById(
            "cancelOfficerEditModal",
        );
        const saveEditButton = document.getElementById("saveOfficerEdit");
        const searchInput = document.getElementById("officerSearch");
        const statusFilter = document.getElementById("officerStatusFilter");
        const emptyState = document.getElementById("officerEmptyState");
        const totalCount = document.getElementById("officerTotalCount");
        const activeCount = document.getElementById("officerActiveCount");
        const inactiveCount = document.getElementById("officerInactiveCount");
        const tableSummary = document.getElementById("officerTableSummary");

        const statusDialog = document.getElementById("officerStatusDialog");
        const confirmIcon = document.getElementById("officerConfirmIcon");
        const confirmTitle = document.getElementById("officerConfirmTitle");
        const confirmDescription = document.getElementById(
            "officerConfirmDescription",
        );
        const confirmCancel = document.getElementById("officerConfirmCancel");
        const confirmSubmit = document.getElementById("officerConfirmSubmit");

        const editFields = {
            id: document.getElementById("editOfficerId"),
            name: document.getElementById("editOfficerName"),
            username: document.getElementById("editOfficerUsername"),
            email: document.getElementById("editOfficerEmail"),
            phone: document.getElementById("editOfficerPhone"),
        };

        const inputValue = (id) =>
            document.getElementById(id)?.value.trim() || "";
        const csrf =
            page.dataset.csrfToken ||
            document.querySelector('meta[name="csrf-token"]')?.content;
        const storeUrl = page.dataset.storeUrl;
        let busy = false;
        let pendingOfficerRow = null;

        function openModal(target) {
            if (!target) return;
            target.classList.add("show");
            target.setAttribute("aria-hidden", "false");
            document.body.style.overflow = "hidden";
            const firstInput = target.querySelector(
                "input:not([type='hidden'])",
            );
            if (firstInput) setTimeout(() => firstInput.focus(), 100);
        }

        function closeModal(target) {
            if (!target) return;
            target.classList.remove("show");
            target.setAttribute("aria-hidden", "true");
            if (
                !modal.classList.contains("show") &&
                !editModal.classList.contains("show")
            ) {
                document.body.style.overflow = "";
            }
        }

        function readCreateData() {
            return {
                nama: inputValue("officerName"),
                username: inputValue("officerUsername"),
                email: inputValue("officerEmail"),
                no_hp: inputValue("officerPhone"),
            };
        }

        function readEditData() {
            return {
                nama: editFields.name?.value.trim() || "",
                username: editFields.username?.value.trim() || "",
                email: editFields.email?.value.trim() || "",
                no_hp: editFields.phone?.value.trim() || "",
            };
        }

        function validateFields(data) {
            if (!data.nama || !data.username || !data.email || !data.no_hp) {
                throw new Error("Semua kolom harus diisi.");
            }
            // Ini hanya validasi UX; Laravel tetap memvalidasi input server-side.
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)) {
                throw new Error("Format email tidak valid.");
            }
        }

        async function sendRequest(url, method, data = null) {
            if (!url)
                throw new Error("Alamat endpoint petugas belum tersedia.");
            if (!csrf)
                throw new Error(
                    "Token CSRF tidak ditemukan. Muat ulang halaman.",
                );

            const response = await fetch(url, {
                method,
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                    "X-CSRF-TOKEN": csrf,
                },
                ...(data !== null ? { body: JSON.stringify(data) } : {}),
            });

            const isJson = (
                response.headers.get("content-type") || ""
            ).includes("application/json");
            const result = isJson ? await response.json() : {};

            if (
                response.redirected ||
                response.status === 401 ||
                response.status === 403 ||
                response.status === 419
            ) {
                throw new Error(
                    "Sesi admin sudah berakhir atau akses ditolak. Login kembali lalu ulangi.",
                );
            }
            if (!response.ok) {
                const messages = Object.values(result.errors || {})
                    .flat()
                    .map(String);
                throw new Error(
                    messages.join("\n") ||
                        result.message ||
                        `Permintaan gagal (HTTP ${response.status}).`,
                );
            }
            if (!isJson) {
                throw new Error(
                    "Server tidak memberikan respons JSON yang diharapkan.",
                );
            }
            return result;
        }

        async function submitRequest(button, url, method, data = null) {
            if (busy) return;
            try {
                if (data !== null) validateFields(data);
                busy = true;
                if (button) button.disabled = true;
                const result = await sendRequest(url, method, data);
                window.alert(result.message || "Perubahan berhasil disimpan.");
                window.location.reload();
                return true;
            } catch (error) {
                window.alert(error.message || "Gagal menyimpan perubahan.");
                return false;
            } finally {
                busy = false;
                if (button) button.disabled = false;
            }
        }

        openButton?.addEventListener("click", () => openModal(modal));
        closeButton?.addEventListener("click", () => closeModal(modal));
        cancelButton?.addEventListener("click", () => closeModal(modal));
        modal.addEventListener("click", (event) => {
            if (event.target === modal) closeModal(modal);
        });
        saveCreateButton?.addEventListener("click", () => {
            submitRequest(saveCreateButton, storeUrl, "POST", readCreateData());
        });

        function openEditModal(button) {
            if (!Object.values(editFields).every(Boolean)) return;
            editFields.id.value = button.dataset.id || "";
            editFields.name.value = button.dataset.name || "";
            editFields.username.value = button.dataset.username || "";
            editFields.email.value = button.dataset.email || "";
            editFields.phone.value = button.dataset.phone || "";
            openModal(editModal);
        }

        closeEditButton?.addEventListener("click", () => closeModal(editModal));
        cancelEditButton?.addEventListener("click", () =>
            closeModal(editModal),
        );
        editModal.addEventListener("click", (event) => {
            if (event.target === editModal) closeModal(editModal);
        });
        saveEditButton?.addEventListener("click", () => {
            const id = editFields.id?.value;
            const row = [...tableBody.querySelectorAll("tr.officer-row")].find(
                (item) => item.dataset.id === id,
            );
            if (!row?.dataset.updateUrl) {
                window.alert(
                    "Data petugas tidak ditemukan. Muat ulang halaman.",
                );
                return;
            }
            submitRequest(
                saveEditButton,
                row.dataset.updateUrl,
                "PUT",
                readEditData(),
            );
        });

        function openOfficerStatusDialog(row) {
            if (
                !statusDialog ||
                !confirmSubmit ||
                !confirmIcon ||
                !confirmTitle ||
                !confirmDescription
            )
                return;
            pendingOfficerRow = row;
            const nextStatus = row.dataset.status !== "active";
            const name =
                row.querySelector(".officer-name")?.textContent.trim() ||
                "Petugas";
            const verb = nextStatus ? "Aktifkan" : "Nonaktifkan";
            const iconName = nextStatus ? "person_check" : "person_off";
            const mode = nextStatus ? "activate" : "deactivate";

            confirmIcon.className = `officer-confirm-icon ${mode}`;
            confirmIcon.replaceChildren();
            const icon = document.createElement("span");
            icon.className = "material-symbols-rounded";
            icon.textContent = iconName;
            confirmIcon.appendChild(icon);

            confirmTitle.textContent = `${verb} Petugas?`;
            confirmDescription.textContent = nextStatus
                ? `Apakah kamu yakin ingin mengaktifkan kembali akun ${name}?`
                : `Apakah kamu yakin ingin menonaktifkan akun ${name}?`;
            confirmSubmit.textContent = `Ya, ${verb}`;
            confirmSubmit.className = `officer-confirm-submit ${mode}`;
            if (!statusDialog.open) statusDialog.showModal();
        }

        tableBody.addEventListener("click", (event) => {
            const editButton = event.target.closest(".officer-edit-btn");
            const toggleButton = event.target.closest(".officer-toggle-btn");
            if (editButton) {
                openEditModal(editButton);
            } else if (toggleButton) {
                const row = toggleButton.closest(".officer-row");
                if (row) openOfficerStatusDialog(row);
            }
        });

        confirmCancel?.addEventListener("click", () => statusDialog?.close());
        statusDialog?.addEventListener("click", (event) => {
            if (event.target === statusDialog) statusDialog.close();
        });
        statusDialog?.addEventListener("close", () => {
            pendingOfficerRow = null;
        });
        confirmSubmit?.addEventListener("click", async () => {
            const row = pendingOfficerRow;
            if (!row?.dataset.statusUrl) {
                window.alert("Alamat perubahan status tidak ditemukan.");
                return;
            }
            const saved = await submitRequest(
                confirmSubmit,
                row.dataset.statusUrl,
                "PATCH",
            );
            if (saved && statusDialog?.open) statusDialog.close();
        });

        function updateStatistics() {
            const rows = [...tableBody.querySelectorAll("tr.officer-row")];
            const total = rows.length;
            const active = rows.filter(
                (row) => row.dataset.status === "active",
            ).length;
            if (totalCount) totalCount.textContent = String(total);
            if (activeCount) activeCount.textContent = String(active);
            if (inactiveCount)
                inactiveCount.textContent = String(total - active);
            if (tableSummary)
                tableSummary.textContent = `Menampilkan ${total} petugas`;
        }

        function filterOfficers() {
            const keyword = searchInput?.value.trim().toLowerCase() || "";
            const selectedStatus = statusFilter?.value || "all";
            const rows = tableBody.querySelectorAll("tr.officer-row");
            let visibleCount = 0;
            rows.forEach((row) => {
                const isVisible =
                    row.textContent.toLowerCase().includes(keyword) &&
                    (selectedStatus === "all" ||
                        row.dataset.status === selectedStatus);
                row.style.display = isVisible ? "" : "none";
                if (isVisible) visibleCount += 1;
            });
            if (emptyState) {
                emptyState.style.display = visibleCount === 0 ? "" : "none";
            }
        }

        searchInput?.addEventListener("input", filterOfficers);
        statusFilter?.addEventListener("change", filterOfficers);
        document.addEventListener("keydown", (event) => {
            if (event.key !== "Escape") return;
            if (editModal.classList.contains("show")) closeModal(editModal);
            else if (modal.classList.contains("show")) closeModal(modal);
        });

        updateStatistics();
        filterOfficers();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initOfficerPage);
    } else {
        initOfficerPage();
    }
})();

/* =====================================================
   GLOBAL SEARCH - MAJA-TIX ADMIN
   Terhubung ke endpoint Laravel GET /admin/search
===================================================== */

document.addEventListener("DOMContentLoaded", function () {
    const searchToggle = document.getElementById("globalSearchToggle");
    const searchOverlay = document.getElementById("globalSearchOverlay");
    const searchPanel = document.getElementById("globalSearchPanel");
    const searchClose = document.getElementById("globalSearchClose");
    const searchForm = document.getElementById("globalSearchForm");
    const searchInput = document.getElementById("globalSearchInput");
    const searchClear = document.getElementById("globalSearchClear");
    const searchResults = document.getElementById("globalSearchResults");

    if (
        !searchToggle ||
        !searchOverlay ||
        !searchPanel ||
        !searchClose ||
        !searchForm ||
        !searchInput ||
        !searchClear ||
        !searchResults
    ) {
        return;
    }

    const searchUrl = searchPanel.dataset.searchUrl || "";
    let debounceTimer = null;
    let activeController = null;
    let resultLinks = [];
    let activeIndex = -1;
    let lastCompletedQuery = "";

    function openGlobalSearch() {
        searchOverlay.classList.add("is-open");
        searchOverlay.setAttribute("aria-hidden", "false");
        searchPanel.setAttribute("aria-hidden", "false");
        document.body.style.overflow = "hidden";

        window.setTimeout(function () {
            searchInput.focus();
            searchInput.select();
        }, 50);
    }

    function closeGlobalSearch() {
        if (debounceTimer) {
            window.clearTimeout(debounceTimer);
            debounceTimer = null;
        }
        if (activeController) {
            activeController.abort();
            activeController = null;
        }

        searchOverlay.classList.remove("is-open");
        searchOverlay.setAttribute("aria-hidden", "true");
        searchPanel.setAttribute("aria-hidden", "true");
        document.body.style.overflow = "";
        searchToggle.focus();
    }

    function setActiveResult(nextIndex) {
        if (!resultLinks.length) {
            activeIndex = -1;
            return;
        }
        if (nextIndex < 0) nextIndex = resultLinks.length - 1;
        if (nextIndex >= resultLinks.length) nextIndex = 0;

        resultLinks.forEach((el, idx) => {
            el.classList.toggle("is-active", idx === nextIndex);
        });
        activeIndex = nextIndex;
        resultLinks[activeIndex]?.scrollIntoView({ block: "nearest" });
    }

    function renderSearchMessage(iconName, title, message) {
        resultLinks = [];
        activeIndex = -1;

        const wrapper = document.createElement("div");
        wrapper.className = "global-search-welcome";

        const iconBox = document.createElement("div");
        iconBox.className = "global-search-welcome-icon";

        const icon = document.createElement("span");
        icon.className = "material-symbols-rounded";
        icon.textContent = iconName;

        const heading = document.createElement("h3");
        heading.textContent = title;

        const description = document.createElement("p");
        description.textContent = message;

        iconBox.appendChild(icon);
        wrapper.append(iconBox, heading, description);
        searchResults.replaceChildren(wrapper);
    }

    function renderWelcome() {
        lastCompletedQuery = "";
        renderSearchMessage(
            "travel_explore",
            "Cari informasi dengan cepat",
            "Ketik minimal 2 karakter untuk mencari event, kode bayar, pemesanan, slot reguler, pengguna, petugas, atau menu admin.",
        );
    }

    function renderLoading(keyword) {
        resultLinks = [];
        activeIndex = -1;

        const wrapper = document.createElement("div");
        wrapper.className = "global-search-loading";

        const spinner = document.createElement("span");
        spinner.className = "global-search-spinner";
        spinner.setAttribute("aria-hidden", "true");

        const text = document.createElement("span");
        text.textContent = `Mencari "${keyword}"...`;

        wrapper.append(spinner, text);
        searchResults.replaceChildren(wrapper);
    }

    function renderResults(payload) {
        const groups = Array.isArray(payload.groups) ? payload.groups : [];
        const total = Number(payload.total || 0);

        if (!groups.length || total === 0) {
            renderSearchMessage(
                "search_off",
                "Tidak ada hasil ditemukan",
                `Tidak ditemukan data yang cocok dengan "${payload.query || searchInput.value.trim()}". Coba kata kunci lain.`,
            );
            return;
        }

        const fragment = document.createDocumentFragment();
        const links = [];

        groups.forEach((group) => {
            const items = Array.isArray(group.items) ? group.items : [];
            if (!items.length) return;

            const section = document.createElement("div");
            section.className = "global-search-group";

            const header = document.createElement("div");
            header.className = "global-search-group-header";

            const label = document.createElement("span");
            label.textContent = group.label || "Hasil";

            const count = document.createElement("small");
            count.textContent = `${items.length}`;

            header.append(label, count);
            section.appendChild(header);

            const list = document.createElement("div");
            list.className = "global-search-group-list";

            items.forEach((item) => {
                const link = document.createElement("a");
                link.className = "global-search-item";
                link.href = item.url || "#";

                const iconWrap = document.createElement("span");
                iconWrap.className = "global-search-item-icon";
                iconWrap.setAttribute("aria-hidden", "true");

                const icon = document.createElement("span");
                icon.className = "material-symbols-rounded";
                icon.textContent = item.icon || "search";
                iconWrap.appendChild(icon);

                const body = document.createElement("span");
                body.className = "global-search-item-body";

                const title = document.createElement("strong");
                title.textContent = item.title || "-";

                const subtitle = document.createElement("small");
                subtitle.textContent = item.subtitle || "";

                body.append(title, subtitle);
                link.append(iconWrap, body);

                if (item.badge) {
                    const badge = document.createElement("span");
                    const tone = [
                        "success",
                        "warning",
                        "danger",
                        "neutral",
                    ].includes(item.badge_tone)
                        ? item.badge_tone
                        : "neutral";
                    badge.className = `global-search-badge is-${tone}`;
                    badge.textContent = item.badge;
                    link.appendChild(badge);
                }

                const arrow = document.createElement("span");
                arrow.className =
                    "material-symbols-rounded global-search-item-arrow";
                arrow.setAttribute("aria-hidden", "true");
                arrow.textContent = "chevron_right";
                link.appendChild(arrow);

                const itemIdx = links.length;
                link.addEventListener("mouseenter", () => {
                    setActiveResult(itemIdx);
                });

                links.push(link);
                list.appendChild(link);
            });

            section.appendChild(list);
            fragment.appendChild(section);
        });

        resultLinks = links;
        activeIndex = -1;
        searchResults.replaceChildren(fragment);

        if (resultLinks.length > 0) {
            setActiveResult(0);
        }
    }

    async function runSearch(keyword) {
        if (!searchUrl) {
            renderSearchMessage(
                "error",
                "Endpoint pencarian tidak tersedia",
                "Konfigurasi URL pencarian admin tidak ditemukan.",
            );
            return;
        }

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();
        searchResults.setAttribute("aria-busy", "true");
        renderLoading(keyword);

        try {
            const url = new URL(searchUrl, window.location.origin);
            url.searchParams.set("q", keyword);

            const response = await fetch(url.toString(), {
                method: "GET",
                credentials: "same-origin",
                signal: activeController.signal,
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            });

            const contentType = (
                response.headers.get("content-type") || ""
            ).toLowerCase();

            if (
                response.redirected ||
                response.status === 401 ||
                response.status === 403 ||
                contentType.includes("text/html")
            ) {
                throw new Error(
                    "Sesi admin sudah berakhir. Silakan login kembali.",
                );
            }

            if (!response.ok) {
                throw new Error(
                    `Pencarian gagal dimuat (HTTP ${response.status}).`,
                );
            }

            const payload = await response.json();
            lastCompletedQuery = keyword;
            renderResults(payload);
        } catch (error) {
            if (error?.name === "AbortError") return;
            renderSearchMessage(
                "error_outline",
                "Gagal memuat hasil pencarian",
                error?.message || "Terjadi kesalahan saat menghubungi server.",
            );
        } finally {
            searchResults.setAttribute("aria-busy", "false");
        }
    }

    function updateClearButton() {
        searchClear.hidden = searchInput.value.length === 0;
    }

    searchToggle.addEventListener("click", openGlobalSearch);
    searchClose.addEventListener("click", closeGlobalSearch);

    searchOverlay.addEventListener("click", function (event) {
        if (event.target === searchOverlay) {
            closeGlobalSearch();
        }
    });

    searchClear.addEventListener("click", function () {
        if (debounceTimer) window.clearTimeout(debounceTimer);
        if (activeController) activeController.abort();
        searchInput.value = "";
        updateClearButton();
        renderWelcome();
        searchInput.focus();
    });

    searchInput.addEventListener("input", function () {
        updateClearButton();
        if (debounceTimer) window.clearTimeout(debounceTimer);

        const keyword = searchInput.value.trim();

        if (keyword.length === 0) {
            if (activeController) activeController.abort();
            renderWelcome();
            return;
        }

        if (keyword.length < 2) {
            if (activeController) activeController.abort();
            renderSearchMessage(
                "keyboard",
                "Ketik minimal 2 karakter",
                "Masukkan minimal 2 karakter agar pencarian data lebih akurat.",
            );
            return;
        }

        debounceTimer = window.setTimeout(function () {
            runSearch(keyword);
        }, 240);
    });

    searchForm.addEventListener("submit", function (event) {
        event.preventDefault();

        const keyword = searchInput.value.trim();
        if (keyword.length < 2) {
            searchInput.focus();
            return;
        }

        if (
            keyword === lastCompletedQuery &&
            activeIndex >= 0 &&
            resultLinks[activeIndex]
        ) {
            window.location.assign(resultLinks[activeIndex].href);
            return;
        }

        if (debounceTimer) window.clearTimeout(debounceTimer);
        runSearch(keyword);
    });

    document.addEventListener("keydown", function (event) {
        const isSearchShortcut =
            (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k";

        if (isSearchShortcut) {
            event.preventDefault();

            if (!searchOverlay.classList.contains("is-open")) {
                openGlobalSearch();
            } else {
                searchInput.focus();
                searchInput.select();
            }
            return;
        }

        if (!searchOverlay.classList.contains("is-open")) return;

        if (event.key === "Escape") {
            closeGlobalSearch();
            return;
        }

        if (event.key === "ArrowDown" && resultLinks.length > 0) {
            event.preventDefault();
            setActiveResult(activeIndex + 1);
            return;
        }

        if (event.key === "ArrowUp" && resultLinks.length > 0) {
            event.preventDefault();
            setActiveResult(activeIndex - 1);
        }
    });

    updateClearButton();
});

// Script Filter Pencarian TIKET REGULER Instan (Client-Side)
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("regularSearchInput");
    const tableRows = document.querySelectorAll(
        "#regularTable tbody tr.regular-table-row",
    );
    const emptyRow = document.getElementById("regularSearchEmptyRow");

    if (!searchInput || tableRows.length === 0) return;

    searchInput.addEventListener("input", function () {
        const keyword = this.value.toLowerCase().trim();
        let visibleCount = 0;

        tableRows.forEach(function (row) {
            const rowText = row.innerText.toLowerCase();
            const isMatch = rowText.includes(keyword);
            row.style.display = isMatch ? "" : "none";
            if (isMatch) visibleCount++;
        });

        if (emptyRow) {
            emptyRow.style.display = visibleCount === 0 ? "" : "none";
        }
    });
});

/* =====================================================
   NOTIFICATION DROPDOWN - DATA LARAVEL SI-GORAY
   Tidak mengubah CSS / markup desain Lutfin.
===================================================== */
document.addEventListener("DOMContentLoaded", function () {
    const wrapper = document.getElementById("notificationWrapper");
    const toggle = document.getElementById("notificationToggle");
    const dropdown = document.getElementById("notificationDropdown");
    const countElement = document.getElementById("notificationCount");
    const summaryElement = document.getElementById("notificationSummary");
    const listElement = document.getElementById("notificationList");
    const markAllButton = document.getElementById("notificationMarkAll");
    if (
        !wrapper ||
        !toggle ||
        !dropdown ||
        !countElement ||
        !summaryElement ||
        !listElement ||
        !markAllButton
    )
        return;

    const csrf = wrapper.dataset.csrf;
    const feedUrl = wrapper.dataset.feedUrl;
    const readUrlTemplate = wrapper.dataset.readUrl;
    const readAllUrl = wrapper.dataset.readAllUrl;
    const seeAllUrl = wrapper.dataset.seeAllUrl;
    const seeAll = dropdown.querySelector(".notification-see-all");
    if (seeAll) seeAll.href = seeAllUrl;
    let notifications = [];

    async function requestJson(url, method = "GET") {
        const response = await fetch(url, {
            method,
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
                ...(method !== "GET" ? { "X-CSRF-TOKEN": csrf } : {}),
            },
        });
        if (!response.ok) {
            if (response.status === 401 || response.status === 403) {
                throw new Error(
                    "Sesi Admin sudah berakhir. Silakan login kembali.",
                );
            }
            throw new Error("Tidak dapat mengambil data notifikasi.");
        }
        return response.json();
    }

    function updateSummary(unread) {
        countElement.textContent = unread > 99 ? "99+" : String(unread);
        countElement.hidden = unread === 0;
        summaryElement.textContent = unread + " belum dibaca";
        markAllButton.disabled = unread === 0;
        markAllButton.style.opacity = unread === 0 ? "0.5" : "1";
        markAllButton.style.cursor = unread === 0 ? "default" : "pointer";
    }

    function renderNotifications() {
        listElement.replaceChildren();
        if (notifications.length === 0) {
            const empty = document.createElement("div");
            empty.className = "notification-empty";
            const text = document.createElement("p");
            text.textContent = "Belum ada notifikasi.";
            empty.appendChild(text);
            listElement.appendChild(empty);
            return;
        }
        notifications.forEach(function (item) {
            const row = document.createElement("div");
            row.className =
                "notification-item" + (item.isRead ? "" : " is-unread");
            row.tabIndex = 0;
            row.setAttribute("role", "link");
            row.setAttribute("aria-label", item.title + ". " + item.message);
            const iconBox = document.createElement("div");
            iconBox.className = "notification-item-icon";
            const icon = document.createElement("span");
            icon.className = "material-symbols-rounded";
            icon.textContent = item.icon;
            iconBox.appendChild(icon);
            const content = document.createElement("div");
            content.className = "notification-item-content";
            const title = document.createElement("h4");
            title.className = "notification-item-title";
            title.textContent = item.title;
            const message = document.createElement("p");
            message.className = "notification-item-message";
            message.textContent = item.message;
            const time = document.createElement("span");
            time.className = "notification-item-time";
            time.textContent = item.time;
            content.append(title, message, time);
            row.append(iconBox, content);
            if (!item.isRead) {
                const indicator = document.createElement("span");
                indicator.className = "notification-unread-indicator";
                row.appendChild(indicator);
            }
            async function openNotification() {
                try {
                    await requestJson(
                        readUrlTemplate.replace(
                            "__ID__",
                            encodeURIComponent(item.id),
                        ),
                        "POST",
                    );
                    window.location.assign(item.url);
                } catch (error) {
                    summaryElement.textContent = error.message;
                }
            }
            row.addEventListener("click", openNotification);
            row.addEventListener("keydown", function (event) {
                if (event.key === "Enter" || event.key === " ") {
                    event.preventDefault();
                    openNotification();
                }
            });
            listElement.appendChild(row);
        });
    }

    async function refreshNotifications() {
        try {
            const data = await requestJson(feedUrl);
            notifications = data.notifications || [];
            updateSummary(data.unread_count || 0);
            renderNotifications();
        } catch (error) {
            summaryElement.textContent = error.message;
            if (notifications.length === 0) {
                listElement.textContent = "Notifikasi tidak dapat dimuat.";
            }
        }
    }
    function closeDropdown() {
        dropdown.hidden = true;
        toggle.setAttribute("aria-expanded", "false");
    }
    toggle.addEventListener("click", function (event) {
        event.stopPropagation();
        dropdown.hidden = !dropdown.hidden;
        toggle.setAttribute("aria-expanded", String(!dropdown.hidden));
        if (!dropdown.hidden) refreshNotifications();
    });
    dropdown.addEventListener("click", (event) => event.stopPropagation());
    document.addEventListener("click", (event) => {
        if (!wrapper.contains(event.target)) closeDropdown();
    });
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && !dropdown.hidden) {
            closeDropdown();
            toggle.focus();
        }
    });
    markAllButton.addEventListener("click", async function () {
        if (markAllButton.disabled) return;
        markAllButton.disabled = true;
        try {
            await requestJson(readAllUrl, "POST");
            await refreshNotifications();
        } catch (error) {
            summaryElement.textContent = error.message;
            markAllButton.disabled = false;
        }
    });
    refreshNotifications();
    window.setInterval(() => {
        if (!document.hidden) refreshNotifications();
    }, 30000);
});

// LAPORAN — Ekspor Excel & PDF (satu handler terpusat)
document.addEventListener("DOMContentLoaded", () => {
    const form = document.querySelector(".report-filter-form");
    const buttons = [
        ...document.querySelectorAll(".report-export-btn[data-export-url]"),
    ];
    if (!buttons.length) return;

    buttons.forEach((btn) => {
        btn.addEventListener("click", async () => {
            const baseUrl = btn.dataset.exportUrl;
            if (!baseUrl) {
                alert("Endpoint ekspor belum tersedia.");
                return;
            }
            if (form && !form.reportValidity()) return;

            const targetUrl = new URL(baseUrl, window.location.origin);
            if (form) {
                for (const [key, value] of new FormData(form).entries()) {
                    targetUrl.searchParams.set(key, String(value));
                }
            }

            buttons.forEach((b) => {
                b.disabled = true;
            });

            try {
                const res = await fetch(targetUrl.toString(), {
                    credentials: "same-origin",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        Accept: "application/json, */*;q=0.8",
                    },
                });

                const contentType = (
                    res.headers.get("content-type") || ""
                ).toLowerCase();

                if (res.redirected || contentType.includes("text/html")) {
                    throw new Error(
                        "Sesi admin sudah berakhir. Silakan login kembali.",
                    );
                }

                if (!res.ok) {
                    let message = "Gagal mengekspor laporan.";
                    try {
                        const data = await res.json();
                        const validationErrors = Object.values(
                            data.errors || {},
                        )
                            .flat()
                            .join(" ");
                        message = validationErrors || data.message || message;
                    } catch {}
                    throw new Error(message);
                }

                const blob = await res.blob();
                const disposition = res.headers.get("Content-Disposition") || "";
                const match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(
                    disposition,
                );
                const ext = btn.classList.contains("pdf") ? "pdf" : "xlsx";
                const filename = match
                    ? decodeURIComponent(match[1].replace(/^"|"$/g, "").trim())
                    : `laporan.${ext}`;

                const objectUrl = URL.createObjectURL(blob);
                const link = Object.assign(document.createElement("a"), {
                    href: objectUrl,
                    download: filename,
                });
                document.body.append(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(objectUrl), 10000);
            } catch (err) {
                alert(err.message || "Gagal mengekspor laporan.");
            } finally {
                buttons.forEach((b) => {
                    b.disabled = false;
                });
            }
        });
    });
});
