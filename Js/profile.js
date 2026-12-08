/**
 * Flash Food - Profile navigation
 * Handles active sidebar links and section scrolling.
 */

(() => {
    "use strict";

    const links = Array.from(
        document.querySelectorAll(
            ".side-nav .side-link[data-section]"
        )
    );

    const sections = links
        .map((link) => {
            const sectionId = link.dataset.section;
            const section = document.getElementById(sectionId);

            return section ? { link, section, sectionId } : null;
        })
        .filter(Boolean);

    if (sections.length === 0) {
        return;
    }

    function setActiveSection(sectionId) {
        sections.forEach(({ link, sectionId: id }) => {
            const active = id === sectionId;
            link.classList.toggle("selected", active);

            if (active) {
                link.setAttribute("aria-current", "location");
            } else {
                link.removeAttribute("aria-current");
            }
        });
    }

    function updateActiveSection() {
        const scrollOffset = 150;
        let activeSectionId = sections[0].sectionId;

        sections.forEach(({ section, sectionId }) => {
            if (section.getBoundingClientRect().top <= scrollOffset) {
                activeSectionId = sectionId;
            }
        });

        setActiveSection(activeSectionId);
    }

    links.forEach((link) => {
        link.addEventListener("click", () => {
            setActiveSection(link.dataset.section);
        });
    });

    let scrollScheduled = false;

    window.addEventListener(
        "scroll",
        () => {
            if (scrollScheduled) {
                return;
            }

            scrollScheduled = true;

            window.requestAnimationFrame(() => {
                updateActiveSection();
                scrollScheduled = false;
            });
        },
        { passive: true }
    );

    window.addEventListener("hashchange", () => {
        const sectionId = decodeURIComponent(
            window.location.hash.slice(1)
        );

        if (sections.some((item) => item.sectionId === sectionId)) {
            setActiveSection(sectionId);
        } else {
            updateActiveSection();
        }
    });

    const initialSectionId = decodeURIComponent(
        window.location.hash.slice(1)
    );

    if (sections.some((item) => item.sectionId === initialSectionId)) {
        setActiveSection(initialSectionId);
    } else {
        updateActiveSection();
    }
})();