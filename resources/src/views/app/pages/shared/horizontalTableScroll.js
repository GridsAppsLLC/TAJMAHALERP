// Mirror the existing reservation table's native horizontal scroll.
export default {
    data() {
        return { showTopScrollbar: false, tableScrollWidth: 0 };
    },
    mounted() {
        window.addEventListener("resize", this.setupTableScrollbars);
        this.setupTableScrollbars();
    },
    updated() {
        this.setupTableScrollbars();
    },
    beforeDestroy() {
        window.removeEventListener("resize", this.setupTableScrollbars);
        if (this._tableScrollElement) this._tableScrollElement.removeEventListener("scroll", this.syncTopFromTable);
    },
    methods: {
        setupTableScrollbars() {
            const root = this.$refs.horizontalTable;
            const element = root ? root.querySelector(".vgt-responsive") : null;
            if (this._tableScrollElement !== element) {
                if (this._tableScrollElement) this._tableScrollElement.removeEventListener("scroll", this.syncTopFromTable);
                this._tableScrollElement = element;
                if (element) element.addEventListener("scroll", this.syncTopFromTable);
            }
            this.tableScrollWidth = element ? element.scrollWidth : 0;
            this.showTopScrollbar = !!element && element.scrollWidth > element.clientWidth;
            if (element && this.$refs.topScrollbar && this.$refs.topScrollbar.scrollLeft !== element.scrollLeft) {
                this.$refs.topScrollbar.scrollLeft = element.scrollLeft;
            }
        },
        syncTableFromTop(event) {
            if (this._tableScrollElement && this._tableScrollElement.scrollLeft !== event.target.scrollLeft) {
                this._tableScrollElement.scrollLeft = event.target.scrollLeft;
            }
        },
        syncTopFromTable(event) {
            if (this.$refs.topScrollbar && this.$refs.topScrollbar.scrollLeft !== event.target.scrollLeft) {
                this.$refs.topScrollbar.scrollLeft = event.target.scrollLeft;
            }
        }
    }
};
