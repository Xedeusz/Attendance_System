export default function registerSpecialLeaveEligibility(Alpine) {
    Alpine.data(
        "specialLeaveEligibility",
        ({
            categoryOptions = {},
            leaveTypeId = "",
            selectedCategory = "",
        } = {}) => ({
            categoryOptions,
            leaveTypeId,
            selectedCategory,
            init() {
                this.$nextTick(() => this.syncSelection());
                this.$watch("leaveTypeId", () => this.rebuild());
            },
            get eventCategoryOptions() {
                return this.categoryOptions[String(this.leaveTypeId)] || [];
            },
            rebuild() {
                const select = this.$refs.eventCategory;
                if (select) {
                    // The first option is always the placeholder.
                    select.length = 1;
                    for (const option of this.eventCategoryOptions) {
                        select.add(new Option(option.label, option.value));
                    }
                }
                this.syncSelection();
            },
            syncSelection() {
                const valid = this.eventCategoryOptions.some(
                    (option) => option.value === this.selectedCategory,
                );
                if (!valid) this.selectedCategory = "";
                const select = this.$refs.eventCategory;
                if (select) select.value = this.selectedCategory;
            },
        }),
    );
}
