(() => {
    const root = document.getElementById("display-root");
    if (!root) return;

    const gateCode = root.dataset.gateCode;
    const rawResetMs = Number(root.dataset.resetMs ?? 0);
    const persistLastScan =
        root.dataset.persistLastScan === "1" || rawResetMs <= 0;
    const resetMs = Number.isFinite(rawResetMs) ? rawResetMs : 0;
    const showPhoto = root.dataset.showPhoto !== "0";

    const clockEl = document.getElementById("display-clock");
    const eventClockEl = document.getElementById("display-event-clock");
    const dateEl = document.getElementById("display-date");
    const standbyPanel = document.getElementById("display-standby");
    const eventPanel = document.getElementById("display-event");
    const eventCard = document.getElementById("display-event-card");
    const eventStatus = document.getElementById("display-event-status");
    const eventName = document.getElementById("display-event-name");
    const eventClass = document.getElementById("display-event-class");
    const eventTime = document.getElementById("display-event-time");
    const progressBar = document.getElementById("display-progress-bar");

    const photoWrapEl = document.getElementById("display-event-photo-wrap");
    const photoEl = document.getElementById("display-event-photo");
    const initialEl = document.getElementById("display-event-initial");

    let resetTimer = null;

    function updateClock() {
        const now = new Date();
        const timeStr = now
            .toLocaleTimeString("id-ID", {
                hour: "2-digit",
                minute: "2-digit",
                second: "2-digit",
                hour12: false,
            })
            .replace(/\./g, ":");

        if (clockEl) clockEl.textContent = timeStr;
        if (eventClockEl) eventClockEl.textContent = timeStr;

        if (dateEl) {
            dateEl.textContent = now.toLocaleDateString("id-ID", {
                weekday: "long",
                day: "numeric",
                month: "long",
                year: "numeric",
            });
        }
    }

    function renderPhoto(studentName, photoUrl) {
        if (!photoWrapEl || !photoEl || !initialEl) return;

        const cleanName = String(studentName || "").trim();
        const initial =
            cleanName && cleanName !== "Kartu Tidak Dikenal"
                ? cleanName.charAt(0).toUpperCase()
                : "?";
        initialEl.textContent = initial;

        if (!showPhoto) {
            photoWrapEl.hidden = true;
            photoEl.hidden = true;
            photoEl.removeAttribute("src");
            return;
        }

        photoWrapEl.hidden = false;
        const cleanUrl = String(photoUrl || "").trim();

        if (!cleanUrl) {
            photoEl.hidden = true;
            photoEl.removeAttribute("src");
            initialEl.hidden = false;
            return;
        }

        photoEl.onerror = () => {
            photoEl.hidden = true;
            photoEl.removeAttribute("src");
            initialEl.hidden = false;
        };

        photoEl.onload = () => {
            initialEl.hidden = true;
            photoEl.hidden = false;
        };

        photoEl.alt = cleanName || "Foto Siswa";
        photoEl.src = cleanUrl;
    }

    function showStandby() {
        if (eventPanel) eventPanel.hidden = true;
        if (standbyPanel) standbyPanel.hidden = false;
        if (progressBar) {
            progressBar.style.transition = "none";
            progressBar.style.width = "0%";
        }
    }

    function showEvent(payload) {
        if (payload.gate_code && payload.gate_code !== gateCode) {
            return;
        }

        if (resetTimer) {
            clearTimeout(resetTimer);
            resetTimer = null;
        }

        eventCard?.classList.remove("is-hadir", "is-terlambat", "is-error");
        if (eventStatus) {
            eventStatus.className = "kiosk-status-label";
        }

        const outcome = payload.outcome;
        let label = "HADIR";

        if (outcome === "hadir") {
            eventCard?.classList.add("is-hadir");
            eventStatus?.classList.add("status-hadir");
            label = "HADIR";
        } else if (outcome === "terlambat") {
            eventCard?.classList.add("is-terlambat");
            eventStatus?.classList.add("status-terlambat");
            label = "TERLAMBAT";
        } else if (outcome === "sudah_absen") {
            eventCard?.classList.add("is-terlambat");
            eventStatus?.classList.add("status-terlambat");
            label = "SUDAH ABSEN";
        } else {
            eventCard?.classList.add("is-error");
            eventStatus?.classList.add("status-error");
            label = "TIDAK DIKENAL";
        }

        const studentName = payload.student?.name || "Kartu Tidak Dikenal";
        const photoUrl = payload.student?.photo_url ?? payload.photo_url ?? "";

        if (eventStatus) eventStatus.textContent = label;
        if (eventName) eventName.textContent = studentName;
        if (eventClass) {
            eventClass.textContent =
                payload.student?.classroom && payload.student.classroom !== "-"
                    ? `Kelas ${payload.student.classroom}`
                    : payload.message || "Silakan hubungi petugas gerbang.";
        }
        if (eventTime) {
            eventTime.textContent = payload.scanned_at
                ? `${payload.scanned_at} WIB`
                : "";
        }

        renderPhoto(studentName, photoUrl);

        if (standbyPanel) standbyPanel.hidden = true;
        if (eventPanel) eventPanel.hidden = false;

        if (persistLastScan) {
            if (progressBar) {
                progressBar.style.transition = "none";
                progressBar.style.width = "0%";
            }
            return;
        }

        if (progressBar) {
            progressBar.style.transition = "none";
            progressBar.style.width = "100%";
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    progressBar.style.transition = `width ${resetMs}ms linear`;
                    progressBar.style.width = "0%";
                });
            });
        }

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
