const ready = () => {
    setupEditor();
    setupCopyButtons();
};

const setupEditor = () => {
    const form = document.querySelector("[data-editor-form]");
    const list = document.querySelector("[data-piece-list]");
    const template = document.querySelector("template[data-piece-template]");
    const addButton = document.querySelector("[data-add-piece]");

    if (!form || !list || !template || !addButton) {
        return;
    }

    const renumber = () => {
        const cards = Array.from(list.querySelectorAll("[data-piece-card]"));
        cards.forEach((card, index) => {
            const slot = card.querySelector("[data-piece-number]");
            const label = card.querySelector("label");

            if (slot) {
                slot.textContent = String(index + 1);
            }

            if (label) {
                label.textContent = `Text piece ${index + 1}`;
            }
        });
    };

    const createCard = (value = "") => {
        const fragment = template.content.cloneNode(true);
        const card = fragment.querySelector("[data-piece-card]");
        const textarea = card?.querySelector("textarea");

        if (!card || !textarea) {
            return null;
        }

        textarea.value = value;
        return card;
    };

    addButton.addEventListener("click", () => {
        const card = createCard();
        if (!card) {
            return;
        }

        list.appendChild(card);
        renumber();
        card.querySelector("textarea")?.focus();
    });

    list.addEventListener("click", (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        const action = target.getAttribute("data-action");
        if (!action) {
            return;
        }

        const card = target.closest("[data-piece-card]");
        if (!(card instanceof HTMLElement)) {
            return;
        }

        if (action === "clone") {
            const source = card.querySelector("textarea");
            const clone = createCard(source instanceof HTMLTextAreaElement ? source.value : "");
            if (!clone) {
                return;
            }

            card.insertAdjacentElement("afterend", clone);
            renumber();
            clone.querySelector("textarea")?.focus();
            return;
        }

        if (action === "remove") {
            const cards = list.querySelectorAll("[data-piece-card]");
            if (cards.length === 1) {
                const textarea = card.querySelector("textarea");
                if (textarea instanceof HTMLTextAreaElement) {
                    textarea.value = "";
                    textarea.focus();
                }
                return;
            }

            card.remove();
            renumber();
        }
    });

    renumber();
};

const setupCopyButtons = () => {
    document.addEventListener("click", async (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        const fieldId = target.getAttribute("data-copy-target");
        if (!fieldId) {
            return;
        }

        const input = document.getElementById(fieldId);
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        try {
            await navigator.clipboard.writeText(input.value);
            const original = target.textContent;
            target.textContent = "Copied";
            window.setTimeout(() => {
                target.textContent = original;
            }, 1400);
        } catch (error) {
            input.focus();
            input.select();
        }
    });
};

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", ready, { once: true });
} else {
    ready();
}
