(() => {
    const menu = document.querySelector("[data-admin-menu]");
    const toggle = document.querySelector("[data-menu-toggle]");
    const close = document.querySelector("[data-menu-close]");
    const setMenu = (open) => {
        document.body.classList.toggle("menu-open", open);
        toggle?.setAttribute("aria-expanded", String(open));
    };
    toggle?.addEventListener("click", () =>
        setMenu(!document.body.classList.contains("menu-open")),
    );
    close?.addEventListener("click", () => setMenu(false));
    menu?.querySelectorAll("a").forEach((link) =>
        link.addEventListener("click", () => setMenu(false)),
    );

    const siteMenu = document.querySelector("[data-site-menu]");
    const siteMenuToggle = document.querySelector("[data-site-menu-toggle]");
    const setSiteMenu = (open) => {
        document.body.classList.toggle("site-menu-open", open);
        siteMenuToggle?.setAttribute("aria-expanded", String(open));
    };
    siteMenuToggle?.addEventListener("click", () =>
        setSiteMenu(!document.body.classList.contains("site-menu-open")),
    );
    document
        .querySelectorAll("[data-site-menu-close]")
        .forEach((button) =>
            button.addEventListener("click", () => setSiteMenu(false)),
        );
    siteMenu
        ?.querySelectorAll("a")
        .forEach((link) =>
            link.addEventListener("click", () => setSiteMenu(false)),
        );
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") setSiteMenu(false);
    });

    document.querySelectorAll("[data-copy]").forEach((button) =>
        button.addEventListener("click", async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy || "");
                const original = button.textContent;
                button.textContent = "Cupom copiado!";
                setTimeout(() => {
                    button.textContent = original;
                }, 1800);
            } catch (_) {}
        }),
    );

    const updateInstallmentAmount = (row, selectors) => {
        const count = row.querySelector(selectors.count);
        const interestFree = row.querySelector(selectors.interestFree);
        const amount = row.querySelector(selectors.amount);
        const amountField = row.querySelector(selectors.amountField);
        if (!count || !interestFree || !amount || !amountField) return;

        const showAmount = count.value !== "" && !interestFree.checked;
        amountField.hidden = !showAmount;
        amount.disabled = !showAmount;
        amount.required = showAmount;
    };

    const primaryInstallmentFields = {
        count: "#installment_count",
        interestFree: "[data-interest-free-toggle]",
        amount: "#installment_amount",
        amountField: "[data-installment-amount-field]",
    };
    const offerForm = document.querySelector(".offer-form");
    const updatePrimaryInstallment = () => {
        if (offerForm) updateInstallmentAmount(offerForm, primaryInstallmentFields);
    };
    offerForm
        ?.querySelector("#installment_count")
        ?.addEventListener("input", updatePrimaryInstallment);
    offerForm
        ?.querySelector("[data-interest-free-toggle]")
        ?.addEventListener("change", updatePrimaryInstallment);
    updatePrimaryInstallment();

    const purchaseOptionsList = document.querySelector(
        "[data-purchase-options-list]",
    );
    const purchaseOptionTemplate = document.querySelector(
        "[data-purchase-option-template]",
    );
    const updatePurchaseOption = (row) =>
        updateInstallmentAmount(row, {
            count: "[data-option-installment-count]",
            interestFree: "[data-option-interest-free]",
            amount: "[data-option-installment-amount]",
            amountField: "[data-option-installment-amount-field]",
        });

    purchaseOptionsList
        ?.querySelectorAll("[data-purchase-option]")
        .forEach(updatePurchaseOption);
    purchaseOptionsList?.addEventListener("input", (event) => {
        const row = event.target.closest("[data-purchase-option]");
        if (row && event.target.matches("[data-option-installment-count]")) {
            updatePurchaseOption(row);
        }
    });
    purchaseOptionsList?.addEventListener("change", (event) => {
        const row = event.target.closest("[data-purchase-option]");
        if (row && event.target.matches("[data-option-interest-free]")) {
            updatePurchaseOption(row);
        }
    });
    purchaseOptionsList?.addEventListener("click", (event) => {
        const removeButton = event.target.closest("[data-remove-purchase-option]");
        removeButton?.closest("[data-purchase-option]")?.remove();
    });

    document
        .querySelector("[data-add-purchase-option]")
        ?.addEventListener("click", () => {
            if (!purchaseOptionsList || !purchaseOptionTemplate) return;

            const index = purchaseOptionsList.dataset.nextIndex;
            purchaseOptionsList.dataset.nextIndex = String(Number(index) + 1);
            const wrapper = document.createElement("div");
            wrapper.innerHTML = purchaseOptionTemplate.innerHTML.replace(
                /__INDEX__/g,
                index,
            );
            const row = wrapper.firstElementChild;
            if (row) {
                purchaseOptionsList.append(row);
                updatePurchaseOption(row);
            }
        });

    document.querySelectorAll("[data-price-mode]").forEach((button) => {
        button.addEventListener("click", () => {
            const mode = button.dataset.priceMode;
            const comparison = button.closest("[data-purchase-comparison]");
            if (!comparison) return;

            button.parentElement
                .querySelectorAll("[data-price-mode]")
                .forEach((tab) => {
                    const active = tab === button;
                    tab.classList.toggle("is-active", active);
                    tab.setAttribute("aria-pressed", String(active));
                });

            comparison
                .querySelectorAll("[data-price-panel]")
                .forEach((panel) =>
                    panel.toggleAttribute(
                        "hidden",
                        panel.dataset.pricePanel !== mode,
                    ),
                );
        });
    });

    document.querySelectorAll(".site-category-menu").forEach((menu) => {
        const trigger = menu.querySelector(":scope > button");
        const setExpanded = (expanded) =>
            trigger?.setAttribute("aria-expanded", String(expanded));

        menu.addEventListener("mouseenter", () => setExpanded(true));
        menu.addEventListener("mouseleave", () => setExpanded(false));
        menu.addEventListener("focusin", () => setExpanded(true));
        menu.addEventListener("focusout", (event) => {
            if (!menu.contains(event.relatedTarget)) setExpanded(false);
        });
    });
})();
