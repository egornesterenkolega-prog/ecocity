<div class="card card-body stack">
    <h2>Управление командой</h2>

    <h3>Заявки на вступление</h3>
    @if($pending->isEmpty())
        <x-empty>Заявок на рассмотрении нет.</x-empty>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead><tr><th>Пользователь</th><th>Подана</th><th>Решение</th></tr></thead>
                <tbody>
                @foreach($pending as $req)
                    <tr>
                        <td data-label="Пользователь">{{ $req->user->name }}</td>
                        <td data-label="Подана">@dt($req->created_at)</td>
                        <td data-label="Решение">
                            <form method="post" class="form" action="{{ route('join-requests.approve', $req) }}">
                                @csrf
                                <div class="form-field">
                                    <label for="c-{{ $req->id }}">Комментарий (необязательно)</label>
                                    <input id="c-{{ $req->id }}" name="comment" maxlength="500" type="text">
                                </div>
                                <div class="btn-group">
                                    <button class="btn btn-primary btn-sm" type="submit">Одобрить</button>
                                    <button class="btn btn-danger btn-sm" type="submit" formaction="{{ route('join-requests.reject', $req) }}">Отклонить</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h3>Приглашения</h3>
    @if($inviteUrl)
        <div class="alert" role="status">
            <p>Ссылка-приглашение (показывается только один раз — скопируйте её сейчас):</p>
            <p><code>{{ $inviteUrl }}</code></p>
        </div>
    @endif
    <form method="post" action="{{ route('teams.invites.store', $team) }}">
        @csrf
        <button class="btn btn-primary" type="submit">Создать приглашение</button>
    </form>
    @if($invites->isNotEmpty())
        <div class="table-wrap">
            <table class="table table-cards">
                <thead><tr><th>Создано</th><th>Действует до</th><th>Использовано</th><th>Статус</th><th></th></tr></thead>
                <tbody>
                @foreach($invites as $inv)
                    <tr>
                        <td data-label="Создано">@dt($inv->created_at)</td>
                        <td data-label="Действует до">@dt($inv->expires_at)</td>
                        <td data-label="Использовано">{{ $inv->uses_count }} из {{ $inv->max_uses }}</td>
                        <td data-label="Статус">{{ __('teams.invite_status.'.$inv->statusKey()) }}</td>
                        <td data-label="Действия">
                            @if($inv->statusKey() === 'active')
                            <form method="post" action="{{ route('invites.destroy', $inv) }}" data-confirm="Отозвать приглашение?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">Отозвать</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($members->count() > 1)
    <h3>Передача капитанства</h3>
    <form method="post" action="{{ route('teams.captain', $team) }}" class="form" data-confirm="Передать права капитана?">
        @csrf
        <div class="form-field">
            <label for="new_captain_id">Новый капитан</label>
            <select id="new_captain_id" name="new_captain_id" required @error('new_captain_id') aria-invalid="true" @enderror>
                <option value="">— выберите участника —</option>
                @foreach($members as $m)
                    @unless($m->is_captain)
                        <option value="{{ $m->user_id }}" @selected((string) old('new_captain_id') === (string) $m->user_id)>{{ $m->user->name }}</option>
                    @endunless
                @endforeach
            </select>
            @error('new_captain_id')<span class="form-error">{{ $message }}</span>@enderror
        </div>
        <x-field name="password" type="password" label="Ваш текущий пароль" required autocomplete="current-password" />
        <button class="btn btn-secondary" type="submit">Передать права</button>
    </form>
    @endif
</div>
