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
            const top = this.$refs.topScrollbar;
            if (element && top) top.style.direction = window.getComputedStyle(element).direction;
            this.showTopScrollbar = !!element && element.scrollWidth > element.clientWidth;
            this.tableScrollWidth = element && top ? Math.max(0, element.scrollWidth - element.clientWidth) + top.clientWidth : 0;
            if (element && this.$refs.topScrollbar && this.$refs.topScrollbar.scrollLeft !== element.scrollLeft) {
                this.$refs.topScrollbar.scrollLeft = element.scrollLeft;
            }
        },
        horizontalScrollLabel(direction) {
            const ar = String(this.$i18n.locale).toLowerCase().startsWith('ar');
            return direction === 'left' ? (ar ? 'تحريك الجدول يساراً' : 'Scroll table left') : (ar ? 'تحريك الجدول يميناً' : 'Scroll table right');
        },
        scrollTableBy(direction) {
            const element = this._tableScrollElement;
            if (!element || (direction !== -1 && direction !== 1)) return;
            element.scrollLeft += direction * Math.max(80, Math.round(element.clientWidth * .65));
            this.syncTopFromTable({target: element});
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
