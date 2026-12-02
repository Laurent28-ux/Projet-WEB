const sidebar = document.querySelector("#admin-sidebar");
const menuToggle = document.querySelector(".menu-toggle");
const sidebarBackdrop = document.querySelector(".sidebar-backdrop");

function setSidebarOpen(isOpen) {
    sidebar?.classList.toggle("is-open", isOpen);
    sidebarBackdrop?.toggleAttribute("hidden", !isOpen);
    menuToggle?.setAttribute("aria-expanded", String(isOpen));
    menuToggle?.setAttribute("aria-label", isOpen ? "Fermer le menu" : "Ouvrir le menu");
}

menuToggle?.addEventListener("click", () => {
    setSidebarOpen(!sidebar?.classList.contains("is-open"));
});

sidebarBackdrop?.addEventListener("click", () => setSidebarOpen(false));

sidebar?.querySelectorAll(".sidebar-nav__link").forEach((link) => {
    link.addEventListener("click", () => {
        sidebar.querySelectorAll(".sidebar-nav__link").forEach((navLink) => {
            navLink.classList.remove("is-active");
            navLink.removeAttribute("aria-current");
        });
        link.classList.add("is-active");
        link.setAttribute("aria-current", "page");
        setSidebarOpen(false);
    });
});

const chartData = {
    week: {
        total: "18 420 €",
        labels: ["Mer", "Jeu", "Ven", "Sam", "Dim", "Lun", "Mar"],
        values: [1600, 2450, 2180, 3520, 2920, 2350, 3400],
        max: 5000,
    },
    month: {
        total: "84 290 €",
        labels: ["1–4", "5–8", "9–12", "13–16", "17–20", "21–24", "25–30"],
        values: [8200, 10600, 9400, 13200, 11800, 15400, 15690],
        max: 18000,
    },
    year: {
        total: "926 540 €",
        labels: ["Déc", "Jan", "Fév", "Mar", "Avr", "Mai", "Juin"],
        values: [54400, 62100, 58900, 73400, 69800, 81300, 92700],
        max: 100000,
    },
};

const chartPeriod = document.querySelector("#chart-period");
const chart = document.querySelector("#revenue-chart");
const chartTotal = document.querySelector("#revenue-total");
const chartTicks = document.querySelectorAll(".chart__grid span");

chartPeriod?.addEventListener("change", () => {
    const data = chartData[chartPeriod.value];
    if (!data || !chart || !chartTotal) {
        return;
    }

    chartTotal.textContent = data.total;
    chart.setAttribute("aria-label", `Graphique des revenus : ${chartPeriod.selectedOptions[0].textContent}`);
    chartTicks.forEach((tick, index) => {
        const tickValue = data.max * (1 - index / (chartTicks.length - 1));
        tick.textContent = `${new Intl.NumberFormat("fr-FR").format(tickValue)} €`;
    });
    chart.querySelectorAll(".chart-bar").forEach((bar, index) => {
        const value = data.values[index];
        const label = data.labels[index];
        const fill = bar.querySelector(".chart-bar__fill");
        const valueLabel = bar.querySelector(".chart-bar__value");
        const dayLabel = bar.querySelector(".chart-bar__label");

        if (fill && valueLabel && dayLabel) {
            const barHeight = `${Math.max(5, (value / data.max) * 100)}%`;
            bar.style.setProperty("--bar-height", barHeight);
            valueLabel.textContent = `${new Intl.NumberFormat("fr-FR").format(value)} €`;
            dayLabel.textContent = label;
        }
    });
});

const reservationSearch = document.querySelector("#reservation-search");
const reservationRows = Array.from(document.querySelectorAll("#reservation-rows tr"));
const visibleReservations = document.querySelector("#visible-reservations");
const noReservations = document.querySelector("#no-reservations");

reservationSearch?.addEventListener("input", () => {
    const query = reservationSearch.value.trim().toLocaleLowerCase("fr");
    let visibleCount = 0;

    reservationRows.forEach((row) => {
        const isMatch = row.dataset.search?.toLocaleLowerCase("fr").includes(query) ?? false;
        row.hidden = !isMatch;
        visibleCount += Number(isMatch);
    });

    if (visibleReservations) {
        visibleReservations.textContent = String(visibleCount);
    }
    if (noReservations) {
        noReservations.hidden = visibleCount > 0;
    }
});

document.querySelector(".notification-button")?.addEventListener("click", (event) => {
    const button = event.currentTarget;
    const isExpanded = button.getAttribute("aria-expanded") === "true";
    button.setAttribute("aria-expanded", String(!isExpanded));
    button.setAttribute("aria-label", isExpanded ? "Notifications, 3 nouvelles" : "Notifications consultées");
    button.querySelector(".notification-dot")?.toggleAttribute("hidden", !isExpanded);
});
