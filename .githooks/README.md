# Git-хуки EcoCity

Подключение (один раз после клонирования): `git config core.hooksPath .githooks`

- `pre-commit` — PHP-синтаксис, Pint (если установлен vendor), запрет `dd(`/`dump(`/`var_dump(`/`ray(`, `.env`, файлов >1 МБ (только staged).
- `commit-msg` — Conventional Commits, ≤72 символов, без точки, запрещены «fix», «update», «wip», «123», «правки», «final», «final2».
- `pre-push` — `php artisan test` при push в `develop`/`main`.

Проверка: закоммитьте файл с `dd(` или сообщение «fix» — коммит будет отклонён.
