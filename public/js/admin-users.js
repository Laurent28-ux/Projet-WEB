const userSearch = document.querySelector("#user-search");
const roleFilter = document.querySelector("#role-filter");
const statusFilter = document.querySelector("#status-filter");
const userRows = Array.from(document.querySelectorAll("#users-rows tr"));
const visibleUsers = document.querySelector("#visible-users");
const noUsers = document.querySelector("#no-users");

function filterUsers() {
    const query = userSearch?.value.trim().toLocaleLowerCase("fr") ?? "";
    const selectedRole = roleFilter?.value ?? "all";
    const selectedStatus = statusFilter?.value ?? "all";
    let count = 0;

    userRows.forEach((row) => {
        const matchesSearch = row.dataset.search?.toLocaleLowerCase("fr").includes(query) ?? false;
        const matchesRole = selectedRole === "all" || row.dataset.role === selectedRole;
        const matchesStatus = selectedStatus === "all" || row.dataset.status === selectedStatus;
        const isVisible = matchesSearch && matchesRole && matchesStatus;

        row.hidden = !isVisible;
        count += Number(isVisible);
    });

    if (visibleUsers) visibleUsers.textContent = String(count);
    if (noUsers) noUsers.hidden = count > 0;
}

[userSearch, roleFilter, statusFilter].forEach((control) => {
    control?.addEventListener(control === userSearch ? "input" : "change", filterUsers);
});

const userModal = document.querySelector("#user-modal");
const openUserModal = document.querySelector("#open-user-modal");
const userForm = document.querySelector("#user-form");

openUserModal?.addEventListener("click", () => {
    if (typeof userModal?.showModal === "function") userModal.showModal();
});

userModal?.querySelector(".modal-close")?.addEventListener("click", () => userModal.close());
userModal?.querySelector(".modal-cancel")?.addEventListener("click", () => userModal.close());

userForm?.addEventListener("submit", (event) => {
    event.preventDefault();
    if (!userForm.reportValidity()) return;

    const formData = new FormData(userForm);
    const firstName = formData.get("firstName").trim();
    const lastName = formData.get("lastName").trim();
    const email = formData.get("email").trim();
    const role = formData.get("role");
    const status = formData.get("status");
    const initials = `${firstName.charAt(0)}${lastName.charAt(0)}`.toUpperCase();

    const row = document.createElement("tr");
    row.dataset.search = `${firstName} ${lastName} ${email}`;
    row.dataset.role = role;
    row.dataset.status = status;

    const statusClass = status === "active" ? "status--confirmed" : status === "pending" ? "status--pending" : "status--cancelled";
    const statusLabel = status === "active" ? "Actif" : status === "pending" ? "En attente" : "Suspendu";
    const roleLabel = role === "admin" ? "Administrateur" : "Client";

    row.innerHTML = `
        <td><span class="client-cell"><span class="avatar avatar--purple">${initials}</span><span><strong>${firstName} ${lastName}</strong><small>${email}</small></span></span></td>
        <td><span class="role-badge ${role === "admin" ? "role-badge--admin" : "role-badge--client"}">${roleLabel}</span></td>
        <td><span class="status ${statusClass}">${statusLabel}</span></td>
        <td><strong>24 novembre 2026</strong></td>
        <td>Jamais connecté</td>
        <td><button class="row-menu user-action" type="button" aria-label="Actions pour ${firstName} ${lastName}" data-user="${firstName} ${lastName}"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></button></td>`;

    const tbody = document.querySelector("#users-rows");
    tbody?.prepend(row);
    userRows.unshift(row);

    const totalUsers = document.querySelector("#total-users");
    if (totalUsers) totalUsers.textContent = (Number(totalUsers.textContent.replace(/\s/g, "")) + 1).toLocaleString("fr-FR");

    if (status === "active") {
        const activeUsers = document.querySelector("#active-users");
        if (activeUsers) activeUsers.textContent = (Number(activeUsers.textContent.replace(/\s/g, "")) + 1).toLocaleString("fr-FR");
    }
    if (status === "pending") {
        const pendingUsers = document.querySelector("#pending-users");
        if (pendingUsers) pendingUsers.textContent = (Number(pendingUsers.textContent.replace(/\s/g, "")) + 1).toLocaleString("fr-FR");
    }

    userForm.reset();
    userModal.close();
    filterUsers();
});

const actionMenu = document.querySelector("#action-menu");
let activeActionRow = null;

function closeActionMenu() {
    if (actionMenu) actionMenu.hidden = true;
    activeActionRow = null;
}

function openActionMenu(button) {
    if (!actionMenu) return;

    const rect = button.getBoundingClientRect();
    const menuWidth = 190;
    actionMenu.style.left = `${Math.min(window.innerWidth - menuWidth - 8, rect.right - menuWidth)}px`;
    actionMenu.style.top = `${rect.bottom + 5}px`;
    actionMenu.hidden = false;
    activeActionRow = button.closest("tr");
}

document.addEventListener("click", (event) => {
    const actionButton = event.target.closest(".user-action");
    if (actionButton) {
        event.stopPropagation();
        openActionMenu(actionButton);
        return;
    }

    const action = event.target.closest("[data-action]");
    if (action && activeActionRow) {
        const name = activeActionRow.querySelector("strong")?.textContent || "cet utilisateur";
        if (action.dataset.action === "delete") activeActionRow.remove();
        if (action.dataset.action === "status") {
            const status = activeActionRow.dataset.status;
            const nextStatus = status === "active" ? "pending" : status === "pending" ? "suspended" : "active";
            activeActionRow.dataset.status = nextStatus;
            const statusElement = activeActionRow.querySelector(".status");
            statusElement.className = `status ${nextStatus === "active" ? "status--confirmed" : nextStatus === "pending" ? "status--pending" : "status--cancelled"}`;
            statusElement.textContent = nextStatus === "active" ? "Actif" : nextStatus === "pending" ? "En attente" : "Suspendu";
        }
        if (action.dataset.action !== "delete" && action.dataset.action !== "status") {
            window.alert(`${action.dataset.action === "view" ? "Profil" : "Modification"} de ${name}`);
        }
        closeActionMenu();
        filterUsers();
        return;
    }

    if (!event.target.closest("#action-menu")) closeActionMenu();
});

window.addEventListener("resize", closeActionMenu);
window.addEventListener("scroll", closeActionMenu, true);
