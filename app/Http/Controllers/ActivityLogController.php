<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(): View
    {
        $logins = ActivityLog::with('user')
            ->where('action', 'Connexion')
            ->latest('date_action')
            ->paginate(5)
            ->onEachSide(2);

        $detailsByLogin = [];
        foreach ($logins as $login) {
            if ($login->user_id === null) {
                $detailsByLogin[$login->id] = collect([$login]);
                continue;
            }

            $sessionEnd = ActivityLog::query()
                ->where('user_id', $login->user_id)
                ->where(function ($query) use ($login): void {
                    $query->where('date_action', '>', $login->date_action)
                        ->orWhere(function ($query) use ($login): void {
                            $query->where('date_action', $login->date_action)
                                ->where('id', '>', $login->id);
                        });
                })
                ->whereIn('action', ['Connexion', 'Déconnexion'])
                ->orderBy('date_action')
                ->orderBy('id')
                ->first();

            $detailsByLogin[$login->id] = ActivityLog::query()
                ->where('user_id', $login->user_id)
                ->where(function ($query) use ($login): void {
                    $query->where('date_action', '>', $login->date_action)
                        ->orWhere(function ($query) use ($login): void {
                            $query->where('date_action', $login->date_action)
                                ->where('id', '>=', $login->id);
                        });
                })
                ->when($sessionEnd !== null, function ($query) use ($sessionEnd): void {
                    $query->where(function ($query) use ($sessionEnd): void {
                        $query->where('date_action', '<', $sessionEnd->date_action)
                            ->orWhere(function ($query) use ($sessionEnd): void {
                                $query->where('date_action', $sessionEnd->date_action)
                                    ->where('id', '<=', $sessionEnd->id);
                            });
                    });
                })
                ->orderBy('date_action')
                ->orderBy('id')
                ->get();
        }

        return view('logs.index', [
            'logs' => $logins,
            'detailsByLogin' => $detailsByLogin,
        ]);
    }

    public function destroy(ActivityLog $log): RedirectResponse
    {
        $log->delete();

        return redirect()->route('logs.index')->with('success', 'Entrée d’historique supprimée.');
    }
}
