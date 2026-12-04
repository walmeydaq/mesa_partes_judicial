document.addEventListener("DOMContentLoaded", () => {
  const btnMenu = document.getElementById("btn-menu");
  const btnClose = document.getElementById("btn-close-drawer");
  const drawer = document.getElementById("mobile-drawer");
  const overlay = document.getElementById("drawer-overlay");

  if (!btnMenu || !drawer || !overlay) return;

  function scrollDrawerActiveItem() {
    if (!document.querySelector("main.user-panel")) return;
    const active = drawer.querySelector(".drawer-menu a.active");
    if (!active) return;
    requestAnimationFrame(() => {
      active.scrollIntoView({ block: "center", inline: "nearest", behavior: "auto" });
    });
  }

  function openDrawer() {
    drawer.classList.add("is-open");
    overlay.classList.add("is-open");
    drawer.setAttribute("aria-hidden", "false");
    btnMenu.setAttribute("aria-expanded", "true");
    document.body.classList.add("drawer-open");
    scrollDrawerActiveItem();
  }

  function closeDrawer() {
    drawer.classList.remove("is-open");
    overlay.classList.remove("is-open");
    drawer.setAttribute("aria-hidden", "true");
    btnMenu.setAttribute("aria-expanded", "false");
    document.body.classList.remove("drawer-open");
  }

  btnMenu.addEventListener("click", openDrawer);
  if (btnClose) btnClose.addEventListener("click", closeDrawer);
  overlay.addEventListener("click", closeDrawer);

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeDrawer();
  });

  drawer.addEventListener("click", (e) => {
    const a = e.target.closest("a");
    if (a) closeDrawer();
  });
});
