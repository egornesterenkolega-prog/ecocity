<x-field name="name" label="Название команды" :value="old('name', $team?->name)" required maxlength="50" hint="От 3 до 50 символов, уникальное среди действующих команд." />
<x-field name="description" label="Описание" type="textarea" :value="old('description', $team?->description)" maxlength="2000" rows="6" hint="До 2000 символов." />
