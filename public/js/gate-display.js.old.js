(() => {
    const root = document.getElementById("display-root");
    if (!root) return;

    const gateCode = root.dataset.gateCode;
    const resetMs = Number(root.dataset.resetMs || 3500);
    const clockEl = document.getElementById("display-clock");
    const dateEl = document.getElementById("display-date");
    const standbyPanel = document.getElementById("display-standby");
    const eventPanel = document.getElementById("display-event");
    const eventCard = document.getElementById("display-event-card");
    const eventStatus = document.getElementById("display-event-status");
    const eventName = document.getElementById("display-event-name");
    const eventClass = document.getElementById("display-event-class");
    const eventTime = document.getElementById("display-event-time");
    const progressBar = document.getElementById("display-progress-bar");

    let resetTimer = null;

    function updateClock() {
        const now = new Date();
        clockEl.textContent = now
            .toLocaleTimeString("id-ID", {
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit",
                hour12: false,
            })
            .replace(/\./g, ":");

        dateEl.textContent = now.toLocaleDateString("id-ID", {
            weekday: "long",
            day: "numeric",
            month: "long",
            year: "numeric",
        });
    }

    function showStandby() {
        eventPanel.hidden = true;
        standbyPanel.hidden = false;
        progressBar.style.transition = "none";
        progressBar.style.width = "0%";
    }

    function showEvent(payload) {
        if (payload.gate_code && payload.gate_code !== gateCode) {
            return;
        }

        if (resetTimer) {
            clearTimeout(resetTimer);
        }

        eventCard.classList.remove("is-hadir", "is-terlambat", "is-error");
        eventStatus.className = "kiosk-status-label";

        const outcome = payload.outcome;
        let label = "HADIR";

        if (outcome === "hadir") {
            eventCard.classList.add("is-hadir");
            eventStatus.classList.add("status-hadir");
            label = "HADIR";
        } else if (outcome === "terlambat") {
            eventCard.classList.add("is-terlambat");
            eventStatus.classList.add("status-terlambat");
            label = "TERLAMBAT";
        } else if (outcome === "sudah_absen") {
            eventCard.classList.add("is-terlambat");
            eventStatus.classList.add("status-terlambat");
            label = "SUDAH ABSEN";
        } else {
            eventCard.classList.add("is-error");
            eventStatus.classList.add("status-error");
            label = "TIDAK DIKENAL";
        }

        eventStatus.textContent = label;
        eventName.textContent = payload.student?.name || "Kartu Tidak Dikenal";
        eventClass.textContent =
            payload.student?.classroom && payload.student.classroom !== "-"
                ? `Kelas ${payload.student.classroom}`
                : payload.message || "Silakan hubungi petugas gerbang.";
        eventTime.textContent = payload.scanned_at
            ? `${payload.scanned_at} WIB`
            : "";

        standbyPanel.hidden = true;
        eventPanel.hidden = false;

        progressBar.style.transition = "none";
        progressBar.style.width = "100%";
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                progressBar.style.transition = `width ${resetMs}ms linear`;
                progressBar.style.width = "0%";
            });
        });

        resetTimer = setTimeout(showStandby, resetMs);
    }

    if (typeof BroadcastChannel !== "undefined") {
        const channel = new BroadcastChannel("min_attendance_display");
        channel.onmessage = (event) => {
            if (event?.data) {
                showEvent(event.data);
            }
        };
    }

    updateClock();
    setInterval(updateClock, 1000);
})();
