<template>
  <div class="col-12 mb-3">
    <details class="taj-field-panel" :dir="catalogLocale === 'ar' ? 'rtl' : 'ltr'" :lang="catalogLocale">
      <summary>{{ $t('TajCatalogFieldsSummary', {count: catalog.selected.length}) }}</summary>
      <fieldset v-for="group in visibleGroups" :key="group.key">
        <legend>{{ localizedLabel(group) }}</legend>
        <small v-if="!allowed(group)" class="text-danger d-block">{{ $t('TajCatalogCategoryMismatch') }}</small>
        <label v-for="item in group.items" :key="item.id">
          <input type="checkbox" :disabled="!allowed(group) && !catalog.selected.includes(item.id)" :checked="catalog.selected.includes(item.id)"
                 @change="toggle(item.id, $event.target.checked)">
          <span>{{ localizedLabel(item) }}</span>
        </label>
      </fieldset>
      <button type="button" v-if="catalog.selected.length" class="btn btn-outline-secondary btn-sm"
              @click="$emit('change', [])">{{ $t('TajCatalogClearSelections') }}</button>
    </details>
  </div>
</template>
<script>
export default {
  props: { category: [Number, String], catalog: { type: Object, required: true } },
  computed: {
    catalogLocale() {
      return this.$i18n.locale === 'ar' ? 'ar' : 'en'
    },
    visibleGroups() {
      return this.catalog.groups.filter(group => this.allowed(group) ||
        group.items.some(item => this.catalog.selected.includes(item.id)))
    }
  },
  methods: {
    localizedLabel(item) {
      return item[this.catalogLocale] || item.en || item.ar
    },
    allowed(group) {
      return !group.categories || !group.categories.length || group.categories.includes(Number(this.category))
    },
    toggle(id, checked) {
      const next = this.catalog.selected.filter(value => value !== id)
      if (checked) next.push(id)
      this.$emit('change', next)
    }
  }
}
</script>
<style scoped>
.taj-field-panel{border:1px solid #d9dce5;border-radius:10px;text-align:start;padding:12px 16px}
summary{cursor:pointer;font-weight:600}
fieldset{margin:14px 0;border:0;min-width:0}
legend{font-size:14px;font-weight:600}
label{position:relative;margin:0 0 6px;margin-inline-end:6px;cursor:pointer}
input{position:absolute;opacity:0}
span{display:inline-block;padding:7px 12px;border:1px solid #ddd;border-radius:18px}
input:focus-visible+span{outline:2px solid #6b4ba8}
input:checked+span{color:white;background:#49376b;border-color:#49376b}
input:checked+span:before{content:'✓ ';font-weight:bold}
</style>
