@extends('layouts.admin')
@section('title', ($record ? 'Edit ' : 'Add ').strtolower($singular))
@section('content')
<div class="page-head"><h1>{{ $record ? 'Edit' : 'Add' }} {{ strtolower($singular) }}</h1><a class="btn btn-light" href="{{ route("$route.index") }}"><i class="fa-solid fa-arrow-left me-1"></i>Back</a></div>
<form method="POST" enctype="multipart/form-data" action="{{ $record ? route("$route.update", $record->id) : route("$route.store") }}">
    @csrf @if ($record) @method('PUT') @endif
    <div class="card"><div class="card-body"><div class="row g-3">
        @foreach ($fields as $field)
            @continue($field->type === 'computed')
            @php
                $name = $field->name;
                $value = old($name, $record ? ($record->getAttributes()[$name] ?? $record->{$name}) : $field->default);
                if ($field->type === 'date' && $value) { $value = substr((string) $value, 0, 10); }
                $required = in_array('required', $field->rules, true);
                $invalid = $errors->has($name) ? 'is-invalid' : '';
            @endphp
            <div class="{{ $field->col }}">
                <label class="form-label {{ $required ? 'req' : '' }}" for="f_{{ $name }}">{{ $field->label }}</label>
                @switch($field->type)
                    @case('select')
                        <select class="form-select {{ $invalid }}" id="f_{{ $name }}" name="{{ $name }}" @required($required)>
                            @foreach ($field->choices() as $key => $label)<option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $label }}</option>@endforeach
                        </select>
                        @break
                    @case('textarea')
                        <textarea class="form-control {{ $invalid }}" id="f_{{ $name }}" name="{{ $name }}" rows="2">{{ $value }}</textarea>
                        @break
                    @case('image')
                        <input class="form-control {{ $invalid }}" type="file" id="f_{{ $name }}" name="{{ $name }}" accept="image/png,image/jpeg">
                        @if ($record && ($record->getAttributes()[$name] ?? null))<img class="thumb mt-2" src="{{ asset('storage/'.$imageFolder.'/'.$record->getAttributes()[$name]) }}" alt="">@endif
                        @break
                    @case('checkboxes')
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($field->choices() as $key => $label)
                                <label class="form-check"><input class="form-check-input" type="checkbox" name="{{ $name }}[]" value="{{ $key }}" @checked(in_array($key, (array) ($record ? old($name, $record->{$name} ?? array_keys($field->choices())) : old($name, array_keys($field->choices())))))> {{ $label }}</label>
                            @endforeach
                        </div>
                        @break
                    @case('datalist')
                        <input class="form-control {{ $invalid }}" id="f_{{ $name }}" name="{{ $name }}" value="{{ $value }}" list="l_{{ $name }}" @required($required) autocomplete="off">
                        <datalist id="l_{{ $name }}">@foreach ($field->choices() as $option)<option value="{{ $option }}">@endforeach</datalist>
                        @break
                    @default
                        <input class="form-control {{ $invalid }}" type="{{ $field->type }}" id="f_{{ $name }}" name="{{ $name }}"
                            @if ($field->type === 'password') autocomplete="new-password" @else value="{{ $value }}" @endif
                            @if ($field->type === 'number') step="any" @endif @required($required)>
                @endswitch
                @if ($field->help)<div class="form-text">{{ $field->help }}</div>@endif
                @error($name)<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
        @endforeach
    </div></div></div>
    <button class="btn btn-primary"><i class="fa-solid fa-check me-1"></i>Save</button>
</form>
@endsection
