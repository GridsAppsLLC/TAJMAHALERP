@if(\App\Services\TajCatalog::ready() && \Illuminate\Support\Facades\Schema::hasTable('taj_catalog_fields'))
@if(\App\Services\TajCatalog::manageable())
<a href="{{ url('/app/store-catalog') }}" style="display:block;padding:16px;text-align:center">إدارة الخصائص والمجموعات والتعديل الجماعي</a>
@endif
<form method="post"  action="{{ route('store.settings.option') }}">
    @csrf
    <h2>خصائص المنتجات والمجموعات</h2>
    @if(session('catalog_saved'))
        <p role="status">تمت إضافة {{ session('catalog_saved') }}</p>
    @endif
    @foreach(['field','field_ar','field_en','option_ar','option_en'] as $key)
        @error($key) <p role="alert">{{ $message }}</p> @enderror
    @endforeach
    <label for="tajField">إضافة خيار إلى</label>
    <select id="tajField" name="field" style="width:100%;padding:12px" onchange="document.getElementById('newTajField').hidden=this.value!=='new'">
        @foreach(\App\Services\TajCatalog::fields() as $key => $labels)
            <option value="{{ $key }}" {{ old('field')===$key?'selected':'' }}>{{ $labels[0] }}</option>
        @endforeach
        <option value="new" {{ old('field')==='new'?'selected':'' }}>+ خاصية جديدة</option>
    </select>
    <div id="newTajField" {{ old('field')==='new'?'':'hidden' }}>
        <label>اسم الخاصية بالعربية<input name="field_ar" maxlength="80" value="{{ old('field_ar') }}"></label>
        <label>اسم الخاصية بالإنجليزية<input name="field_en" dir="ltr" maxlength="80" value="{{ old('field_en') }}"></label>
    </div>
    <label>الخيار بالعربية<input name="option_ar" required maxlength="100" value="{{ old('option_ar') }}"></label>
    <label>الخيار بالإنجليزية<input name="option_en" dir="ltr" required maxlength="100" value="{{ old('option_en') }}"></label>
    <button type="submit">إضافة الخيار</button>
</form>
@endif
