@php
    $catalogLocale = app()->getLocale() === 'ar' ? 'ar' : 'en';
    $labelIndex = $catalogLocale === 'ar' ? 0 : 1;
    $posContext = request('embed') === 'pos' ? ['embed'=>'pos'] : [];
    $routeContext = array_merge($posContext,['lang'=>$catalogLocale]);
@endphp
<!doctype html>
<html dir="{{ $catalogLocale==='ar'?'rtl':'ltr' }}" lang="{{ $catalogLocale }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ __('taj_catalog.title') }}</title>

<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Cairo:300,400,400i,600,700,800,900">
<link rel="stylesheet" href="{{ asset('css/taj-catalog-pos.css') }}?v={{ filemtime(public_path('css/taj-catalog-pos.css')) }}"></head><body class="{{ $posContext ? 'pos-embedded' : '' }}"><main data-taj-catalog>
@if(!$posContext)
<div class="line catalog-heading-links">
<a href="{{ route('store.settings') }}">{{ __('taj_catalog.back') }}</a>
<a href="{{ route('taj.manage',array_merge(request()->query(),['lang'=>$catalogLocale==='ar'?'en':'ar'])) }}" lang="{{ $catalogLocale==='ar'?'en':'ar' }}">{{ $catalogLocale==='ar'?'English':'العربية' }}</a>
</div>
<h1>{{ __('taj_catalog.heading') }}</h1>
@endif
<nav>
@foreach(['fields'=>'fields','collection'=>'collections','bulk'=>'bulk'] as $key=>$text)
@if($key!=='bulk' || auth()->user()->can('update',\App\Models\Product::class))
<a href="{{ route('taj.manage',array_merge($routeContext,['tab'=>$key])) }}" @if($tab===$key) aria-current="page" @endif>{{ __('taj_catalog.'.$text) }}</a>
@endif
@endforeach
</nav>
@if(session('catalog_saved'))<div role="status" class="good">{{ session('catalog_saved') }}</div>@endif
@if($errors->any())<div role="alert" class="bad">{{ $errors->first() }}</div>@endif
@if($tab!=='bulk')
<details><summary>+ {{ __('taj_catalog.'.($tab==='collection'?'new_collection':'new_field_option')) }}</summary>
<form method="post" action="{{ route('store.settings.option') }}">@csrf
<input type="hidden" name="lang" value="{{ $catalogLocale }}">
@if($tab==='collection')<input type="hidden" name="field" value="collection">
@else
<label>{{ __('taj_catalog.field') }}<select name="field" onchange="document.getElementById('names').hidden=this.value!=='new'">
@foreach($fields as $key=>$labels)
@if($key!=='collection')<option value="{{ $key }}">{{ $labels[$labelIndex] }}</option>@endif
@endforeach
<option value="new">{{ __('taj_catalog.new_field') }}</option></select></label>
<div hidden id="names"><div class="grid"><label>{{ __('taj_catalog.field_ar') }}<input name="field_ar" dir="rtl" maxlength="80"></label><label>{{ __('taj_catalog.field_en') }}<input dir="ltr" name="field_en" maxlength="80"></label></div></div>
@endif
<div class="grid"><label>{{ __('taj_catalog.name_ar') }}<input name="option_ar" dir="rtl" required maxlength="100"></label><label>{{ __('taj_catalog.name_en') }}<input name="option_en" dir="ltr" required maxlength="100"></label></div>
<button>{{ __('taj_catalog.add') }}</button>
</form></details>
@if($tab==='collection')<p class="hint">{{ __('taj_catalog.collection_hint') }}</p>@endif
@foreach($fields as $key=>$labels)
@continue(($key==='collection') !== ($tab==='collection'))
<details @if($key==='collection') open @endif>
<summary>{{ $labels[$labelIndex] }} <small>{{ __('taj_catalog.option_count',['count'=>$groups->get($key,collect())->count()]) }}</small></summary>
@if($key!=='collection')
<form method="post" action="{{ route('taj.save') }}">@csrf
<input type="hidden" name="lang" value="{{ $catalogLocale }}">
<input type="hidden" name="field" value="{{ $key }}">
<div class="grid"><label>{{ __('taj_catalog.field_name_ar') }}<input name="ar" dir="rtl" required maxlength="80" value="{{ $labels[0] }}"></label><label>{{ __('taj_catalog.name_en') }}<input dir="ltr" name="en" required maxlength="80" value="{{ $labels[1] }}"></label></div>
<strong>{{ __('taj_catalog.primary_categories') }}</strong><div class="hint">{{ __('taj_catalog.category_hint') }}</div>
<div class="choices">
@foreach($categories as $id=>$name)
<label><input type="checkbox" name="categories[]" value="{{ $id }}" {{ in_array($id,$limits[$key]??[])?'checked':'' }}> <bdi>{{ $name }}</bdi></label>
@endforeach
</div>
<button name="action" value="field">{{ __('taj_catalog.save_field') }}</button>
@if(!isset(config('taj_catalog.fields')[$key]) && !$groups->has($key))
<button name="action" value="delete_field" class="danger" data-confirm="{{ __('taj_catalog.confirm_delete_field') }}" onclick="return confirm(this.dataset.confirm)">{{ __('taj_catalog.delete_field') }}</button>
@endif
</form>
<h2 style="margin-top:24px">{{ __('taj_catalog.options') }}</h2>
@endif
@foreach($groups->get($key,collect()) as $item)
<form class="row" method="post" enctype="multipart/form-data" action="{{ route('taj.save') }}">@csrf
<input type="hidden" name="lang" value="{{ $catalogLocale }}">
<input type="hidden" name="id" value="{{ $item->id }}">
<label>{{ __('taj_catalog.arabic') }}<input name="ar" dir="rtl" required maxlength="100" value="{{ $item->ar }}"></label>
<label>{{ __('taj_catalog.english') }}<input name="en" dir="ltr" required maxlength="100" value="{{ $item->en }}"></label>
<label>{{ __('taj_catalog.position') }}<input name="position" type="number" min="0" max="9999" required value="{{ $item->position }}"></label>
<button name="action" value="option">{{ __('taj_catalog.save') }}</button>
@if(!$item->rule_key && empty($counts[$item->id]))
<button class="danger" name="action" value="delete_option" data-confirm="{{ __('taj_catalog.confirm_delete') }}" onclick="return confirm(this.dataset.confirm)">{{ __('taj_catalog.delete') }}</button>
@endif
<div class="full line">
@if($key==='collection')
@if($item->image_path)<img alt="{{ $item->{$catalogLocale} }}" src="{{ route('taj.image',[$item->id,basename($item->image_path)]) }}"><label><input type="checkbox" name="clear_image" value="1">{{ __('taj_catalog.remove_image') }}</label>@endif
<label>{{ __('taj_catalog.collection_image') }}<input name="image" type="file" accept="image/jpeg,image/png,image/webp"></label>
@endif
<small>{{ $item->rule_key ? __('taj_catalog.automatic',['rule'=>__('taj_catalog.rules.'.$item->rule_key)]) : __('taj_catalog.linked_products',['count'=>$counts[$item->id]??0]) }}</small>
</div></form>
@endforeach
</details>
@endforeach
@else
<div class="coverage-summary">
<div class="coverage-info">
<strong>{{ __('taj_catalog.coverage_title',['assigned'=>$visibleAssigned,'total'=>$visibleTotal]) }}</strong>
<span>{{ __('taj_catalog.coverage_text',['remaining'=>$visibleTotal-$visibleAssigned]) }}</span>
<progress max="{{ max(1,$visibleTotal) }}" value="{{ $visibleAssigned }}" aria-label="{{ __('taj_catalog.coverage_aria') }}"></progress>
</div>
<a class="review-link" href="{{ route('taj.manage',array_merge($routeContext,['tab'=>'bulk','visibility'=>'visible','coverage'=>'missing'])) }}">{{ __('taj_catalog.review_missing') }}</a>
</div>

<form class="box" method="get" action="{{ route('taj.manage') }}">
<input type="hidden" name="tab" value="bulk">
<input type="hidden" name="lang" value="{{ $catalogLocale }}">
@if($posContext)<input type="hidden" name="embed" value="pos">@endif
<div class="grid"><label>{{ __('taj_catalog.search_name') }}<input name="q" dir="auto" maxlength="80" value="{{ request('q') }}"></label>
<label>{{ __('taj_catalog.category') }}<select name="category"><option value="">{{ __('taj_catalog.all_categories') }}</option>
@foreach($categories as $id=>$name)<option value="{{ $id }}" {{ (string)request('category')===(string)$id?'selected':'' }}>{{ $name }}</option>@endforeach
</select></label>
<label>{{ __('taj_catalog.visibility') }}<select name="visibility">
<option value="all" {{ !request('visibility') || request('visibility')==='all'?'selected':'' }}>{{ __('taj_catalog.all_products') }}</option>
<option value="visible" {{ request('visibility')==='visible'?'selected':'' }}>{{ __('taj_catalog.visible') }}</option>
<option value="hidden" {{ request('visibility')==='hidden'?'selected':'' }}>{{ __('taj_catalog.hidden') }}</option>
</select></label>
<label>{{ __('taj_catalog.images') }}<select name="media">
<option value="">{{ __('taj_catalog.all') }}</option>
<option value="with" {{ request('media')==='with'?'selected':'' }}>{{ __('taj_catalog.with_image') }}</option>
<option value="without" {{ request('media')==='without'?'selected':'' }}>{{ __('taj_catalog.without_image') }}</option>
</select></label>
<label>{{ __('taj_catalog.specific_attribute') }}<select name="attribute">
<option value="">{{ __('taj_catalog.all_attributes') }}</option>
@foreach($fields as $key=>$labels)
@if($key!=='collection')<option value="{{ $key }}" {{ request('attribute')===$key?'selected':'' }}>{{ $labels[$labelIndex] }}</option>@endif
@endforeach
</select></label>

<label>{{ __('taj_catalog.coverage') }}<select name="coverage">
<option value="">{{ __('taj_catalog.all_products') }}</option>
<option value="missing" {{ request('coverage')==='missing'?'selected':'' }}>{{ __('taj_catalog.missing') }}</option>
<option value="assigned" {{ request('coverage')==='assigned'?'selected':'' }}>{{ __('taj_catalog.assigned') }}</option>
</select></label></div><p class="filter-hint">{{ __('taj_catalog.filter_hint') }}</p><button>{{ __('taj_catalog.search') }}</button> <a href="{{ route('taj.manage',array_merge($routeContext,['tab'=>'bulk'])) }}">{{ __('taj_catalog.clear_filters') }}</a></form>
<form method="post" action="{{ route('taj.save') }}" id="batch">@csrf
<input type="hidden" name="lang" value="{{ $catalogLocale }}">
<input type="hidden" name="action" value="bulk">
<div class="box"><h2>{{ __('taj_catalog.products_count',['count'=>$products->total()]) }}</h2>
<label><input type="checkbox" id="all"> {{ __('taj_catalog.select_page',['count'=>$products->count()]) }}</label>
<div class="products">
@forelse($products as $p)
@php
    $filename = collect(explode(',', (string)$p->image))->map(function ($name) { return trim($name); })->first(function ($name) {
        return $name && $name !== 'no-image.png' && basename($name)===$name && strpos($name, chr(92))===false && strpos($name, '/')===false;
    });
    $photo = $filename ? asset('images/products/'.rawurlencode($filename)) : null;
    $isVisible = ($p->is_active === null || (int)$p->is_active===1) && !in_array((int)$p->id,$hiddenIds,true);
    $current = $assignedOptions->get($p->id,collect());
@endphp
<div class="product-row">
<label>
<input type="checkbox" name="products[]" value="{{ $p->id }}">
@if($photo)<img alt="" loading="{{ $loop->index < 6 ? 'eager' : 'lazy' }}" decoding="async" src="{{ $photo }}" onerror="this.onerror=null;this.src='{{ asset('images/products/no-image.png') }}'">@else<span class="product-preview">{{ __('taj_catalog.no_photo') }}</span>@endif
<span class="product-description">
<strong><bdi>{{ $p->name }}</bdi></strong>
<small><bdi>{{ $p->code }}</bdi> · <bdi>{{ $categories[$p->category_id]??__('taj_catalog.uncategorized') }}</bdi> @unless($isVisible)<span class="visibility-hidden">· {{ __('taj_catalog.hidden_short') }}</span>@endunless</small>
<span class="product-tags">
@if($current->isEmpty())<span class="attribute-missing">{{ __('taj_catalog.missing') }}</span>@else
@foreach($current as $option)<span class="product-tag">{{ $fields[$option->field][$labelIndex]??$option->field }}: {{ $option->{$catalogLocale} }}</span>@endforeach
@endif
</span>
</span>
</label>
<a class="product-edit" @if($posContext) target="_top" @endif href="{{ url('/app/products/edit/'.$p->id) }}">{{ __('taj_catalog.edit') }}</a>
</div>

@empty<p>{{ __('taj_catalog.no_products') }}</p>@endforelse
</div>
<div class="pages">
@if($products->previousPageUrl())<a href="{{ $products->previousPageUrl() }}">{{ __('taj_catalog.previous') }}</a>@endif
{{ $products->currentPage() }} / {{ $products->lastPage() }}
@if($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">{{ __('taj_catalog.next') }}</a>@endif
</div></div>
<h2>{{ __('taj_catalog.manual_groups') }}</h2>
@foreach($fields as $key=>$labels)
@continue(!$groups->has($key))
<details><summary>{{ $labels[$labelIndex] }}</summary>
@if(!empty($limits[$key]))<small>{{ __('taj_catalog.available_for',['categories'=>$categories->only($limits[$key])->implode($catalogLocale==='ar'?'، ':', ')]) }}</small>@endif
<div class="choices">
@foreach($groups[$key] as $item)
@if(!$item->rule_key)<label><input name="options[]" type="checkbox" value="{{ $item->id }}"> {{ $item->{$catalogLocale} }}</label>@endif
@endforeach
</div></details>
@endforeach
<div class="bar line"><select aria-label="{{ __('taj_catalog.operation') }}" name="mode"><option value="add">{{ __('taj_catalog.add_selected') }}</option><option value="remove">{{ __('taj_catalog.remove_selected') }}</option></select>
<output id="count"></output><button id="go" disabled>{{ __('taj_catalog.apply') }}</button></div>
</form>
<script>
const form=document.querySelector('#batch'), all=document.querySelector('#all'), count=document.querySelector('#count');
const selectionTemplate=@json(__('taj_catalog.selection_count')), confirmTemplate=@json(__('taj_catalog.bulk_confirm'));
const list=()=>[...form.querySelectorAll('.products input')];
function update(){
 const n=list().filter(x=>x.checked).length, m=form.querySelectorAll('.choices input:checked').length;
 count.textContent=selectionTemplate.replace(':products',n).replace(':options',m);
 all.checked=n>0 && n===list().length;
 all.indeterminate=n>0 && n<list().length;
 document.querySelector('#go').disabled=!n||!m;
}
all.onchange=()=>{list().forEach(x=>x.checked=all.checked);update()};
form.onchange=update;
form.onsubmit=()=>confirm(confirmTemplate.replace(':action',form.elements.mode.selectedOptions[0].text).replace(':count',count.textContent));
update();
</script>
@endif
</main></body></html>
