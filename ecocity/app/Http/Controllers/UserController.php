<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlockUserRequest;
use App\Http\Requests\UserIndexRequest;
use App\Models\User;
use App\Services\UserBlockService;
use App\Services\UserListService;
use App\Support\CsvResponse;
use App\Support\Dt;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(UserIndexRequest $request, UserListService $list): View
    {
        $this->authorize('viewAny', User::class);
        $filters = $request->validated();

        return view('users.index', [
            'users' => $list->query($filters)->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function export(UserIndexRequest $request, UserListService $list): StreamedResponse
    {
        $this->authorize('export', User::class);
        $rows = $list->query($request->validated())->lazy()->map(fn (User $u) => [
            $u->name,
            $u->phone,
            $u->email,
            $u->activeMembership?->team?->name ?? '',
            $u->activeMembership?->is_captain ? __('accounts.yes') : __('accounts.no'),
            $u->is_blocked ? __('accounts.status_blocked') : __('accounts.status_active'),
            Dt::format($u->created_at),
        ]);

        return CsvResponse::stream('users.csv', [
            'Имя', 'Телефон', 'Email', 'Команда', 'Капитан', 'Статус', 'Дата регистрации',
        ], $rows);
    }

    public function block(BlockUserRequest $request, User $user, UserBlockService $service): RedirectResponse
    {
        $this->authorize('block', $user);
        $service->block($user, $request->validated('reason'), $request->user());

        return back()->with('success', __('accounts.user_blocked_ok', ['name' => $user->name]));
    }

    public function unblock(Request $request, User $user, UserBlockService $service): RedirectResponse
    {
        $this->authorize('block', $user);
        $service->unblock($user, $request->user());

        return back()->with('success', __('accounts.user_unblocked_ok', ['name' => $user->name]));
    }
}
