<template>
    <div class="main-content taj-catalog-pos">
        <breadcumb :page="$t('TajCatalogTitle')" :folder="$t('TajCatalogMenu')"/>
        <div v-if="currentUserPermissions === null" class="card p-4" role="status">
            <span class="spinner-border spinner-border-sm mr-2" aria-hidden="true"></span>
            {{ $t('TajCatalogLoading') }}
        </div>
        <div v-else-if="!canManage" class="alert alert-warning" role="alert">
            {{ $t('TajCatalogDenied') }}
        </div>
        <div v-else class="taj-catalog-content">
            <div v-if="loading" class="catalog-frame-loading" role="status">
                <span class="spinner-border spinner-border-sm mr-2" aria-hidden="true"></span>
                {{ $t('TajCatalogLoading') }}
            </div>
            <div v-if="failed" class="alert alert-warning" role="alert">
                {{ $t('TajCatalogUnavailable') }}
                <button type="button" class="btn btn-outline-primary btn-sm ml-2" @click="reloadFrame">{{ $t('TajCatalogRetry') }}</button>
            </div>
            <iframe v-show="!failed" :key="frameKey" ref="catalogFrame"
                    class="taj-catalog-frame" :title="$t('TajCatalogTitle')"
                    :src="frameUrl" :style="{height: frameHeight + 'px'}" @load="onFrameLoad"></iframe>
        </div>
    </div>
</template>

<script>
import {mapGetters} from 'vuex';

export default {
    data() {
        return {
            frameUrl: '/store-management/catalog?embed=pos',
            frameHeight: 620,
            frameKey: 0,
            loading: true,
            failed: false,
            resizeObserver: null,
        };
    },
    computed: {
        ...mapGetters(['currentUserPermissions']),
        catalogLocale() {
            return this.$i18n.locale === 'ar' ? 'ar' : 'en';
        },
        canManage() {
            return (this.currentUserPermissions || []).includes('taj_catalog_manage');
        },
    },
    watch: {
        catalogLocale() {
            this.syncLocale();
        },
    },
    created() {
        this.frameUrl = this.localizedUrl(this.frameUrl);
    },
    mounted() {
        window.addEventListener('resize', this.resizeFrame);
    },
    beforeDestroy() {
        window.removeEventListener('resize', this.resizeFrame);
        this.disconnectObserver();
    },
    methods: {
        localizedUrl(raw) {
            const url = new URL(raw || '/store-management/catalog?embed=pos', window.location.origin);
            if (url.origin !== window.location.origin || url.pathname !== '/store-management/catalog') {
                return '/store-management/catalog?embed=pos&lang=' + this.catalogLocale;
            }
            url.searchParams.set('embed', 'pos');
            url.searchParams.set('lang', this.catalogLocale);
            return url.pathname + url.search;
        },
        syncLocale() {
            const frame = this.$refs.catalogFrame;
            let raw = this.frameUrl;
            try {
                if (frame && frame.contentWindow &&
                    frame.contentWindow.location.pathname === '/store-management/catalog') {
                    raw = frame.contentWindow.location.href;
                }
            } catch (_) {
                // Fall back to the last same-origin catalog URL.
            }
            this.disconnectObserver();
            this.loading = true;
            this.failed = false;
            this.frameUrl = this.localizedUrl(raw);
            this.frameKey += 1;
        },
        disconnectObserver() {
            if (this.resizeObserver) {
                this.resizeObserver.disconnect();
                this.resizeObserver = null;
            }
        },
        resizeFrame() {
            const frame = this.$refs.catalogFrame;
            if (!frame || this.failed) return;
            try {
                const main = frame.contentDocument && frame.contentDocument.querySelector('[data-taj-catalog]');
                if (main) {
                    this.frameHeight = Math.max(440, Math.ceil(main.getBoundingClientRect().height) + 8);
                }
            } catch (_) {
                // The frame must remain same-origin.
            }
        },
        onFrameLoad() {
            this.disconnectObserver();
            const frame = this.$refs.catalogFrame;
            if (!frame) return;
            this.loading = false;
            try {
                const doc = frame.contentDocument;
                const main = doc && doc.querySelector('[data-taj-catalog]');
                if (!main || frame.contentWindow.location.pathname !== '/store-management/catalog') {
                    this.failed = true;
                    return;
                }
                this.failed = false;
                this.resizeFrame();
                if (typeof ResizeObserver !== 'undefined') {
                    this.resizeObserver = new ResizeObserver(() => this.resizeFrame());
                    this.resizeObserver.observe(main);
                }
            } catch (_) {
                this.failed = true;
            }
        },
        reloadFrame() {
            this.disconnectObserver();
            this.failed = false;
            this.loading = true;
            this.frameKey += 1;
        },
    },
};
</script>

<style scoped>
.taj-catalog-pos{min-width:0}
.taj-catalog-content{position:relative;min-width:0}
.taj-catalog-frame{display:block;width:100%;border:0;border-radius:12px;background:transparent;min-height:440px}
.catalog-frame-loading{padding:12px;font-size:14px;color:#70655b}
</style>
