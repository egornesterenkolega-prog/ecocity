@php $e = $event; @endphp
<x-field name="title" label="Название" :value="old('title', $e->title)" required maxlength="150" />
<x-select name="direction_id" label="Направление деятельности" :options="$directions" :value="old('direction_id', $e->direction_id)" placeholder="Выберите направление" required />
<x-field name="description" label="Описание" type="textarea" rows="8" :value="old('description', $e->description)" required hint="От 50 до 10000 символов" />
<div class="form-row">
    <x-field name="starts_at" label="Начало (Asia/Almaty)" type="datetime-local" :value="old('starts_at', $e->starts_at ? \App\Support\Dt::forInput($e->starts_at) : '')" required />
    <x-field name="ends_at" label="Окончание (Asia/Almaty)" type="datetime-local" :value="old('ends_at', $e->ends_at ? \App\Support\Dt::forInput($e->ends_at) : '')" required hint="Не более 12 часов от начала" />
</div>
<x-field name="address" label="Адрес места проведения" :value="old('address', $e->address)" required maxlength="255" />
<x-field name="capacity" label="Максимальное количество участников" type="number" :value="old('capacity', $e->capacity)" :min="config('ecocity.min_team_size')" max="1000" required />
<div class="form-row">
    <x-field name="registration_starts_at" label="Начало регистрации" type="datetime-local" :value="old('registration_starts_at', $e->registration_starts_at ? \App\Support\Dt::forInput($e->registration_starts_at) : '')" required />
    <x-field name="registration_ends_at" label="Окончание регистрации" type="datetime-local" :value="old('registration_ends_at', $e->registration_ends_at ? \App\Support\Dt::forInput($e->registration_ends_at) : '')" required />
</div>
<div class="form-field">
    <label for="f-image">Изображение (JPEG, PNG или WebP, до 2 МБ, не менее 800×450)</label>
    <input id="f-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" @error('image') aria-invalid="true" aria-describedby="f-image-error" @enderror>
    @error('image')<span class="form-error" id="f-image-error">{{ $message }}</span>@enderror
</div>
@if($e->exists && $e->image)
    <img src="{{ $e->imageUrl(true) }}" alt="Текущее изображение" width="400" height="225" loading="lazy">
    <label class="choice"><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))> Удалить изображение</label>
@endif
