/*
 * Filament 5 single-open navigation accordion.
 *
 * Filament owns the actual disclosure state through its Alpine sidebar store.
 * This listener closes other groups before Filament handles the clicked group,
 * leaving Filament's native click handling, transitions, and accessibility
 * attributes intact.
 */
document.addEventListener(
    'click',
    (event) => {
        const trigger = event.target.closest(
            '.fi-sidebar-group-btn, .fi-sidebar-group-collapse-btn'
        );

        if (!trigger) {
            return;
        }

        const clickedGroup = trigger.closest('.fi-sidebar-group[data-group-label]');
        const sidebar = window.Alpine?.store('sidebar');

        if (
            !clickedGroup ||
            !sidebar ||
            typeof sidebar.groupIsCollapsed !== 'function' ||
            typeof sidebar.toggleCollapsedGroup !== 'function'
        ) {
            return;
        }

        const clickedLabel = clickedGroup.dataset.groupLabel;

        document
            .querySelectorAll('.fi-sidebar-group[data-group-label]')
            .forEach((group) => {
                if (group === clickedGroup) {
                    return;
                }

                const label = group.dataset.groupLabel;

                if (!sidebar.groupIsCollapsed(label)) {
                    sidebar.toggleCollapsedGroup(label);
                }
            });
    },
    true
);
