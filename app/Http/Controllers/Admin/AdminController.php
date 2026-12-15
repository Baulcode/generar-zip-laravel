<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Export;
use App\Models\User;
use App\Services\ZipBuilder;
use App\Exceptions\ZipException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(): View
    {
        return view('admin.index', [
            'users' => User::withCount('files')->withSum('files', 'size')->orderBy('name')->get(),
            'exports' => Export::with(['user', 'sourceUser'])->latest()->paginate(20),
        ]);
    }

    /** Genera (en cola) un ZIP con todos los archivos de un usuario. El ZIP es del admin. */
    public function zipUser(Request $request, User $user, ZipBuilder $zip): RedirectResponse
    {
        $files = $user->files()->get();

        try {
            $zip->ensureAvailable();
            $zip->entries($files);
        } catch (ZipException $e) {
            return back()->withErrors(['zip' => $e->getMessage()]);
        }

        Export::dispatchFor($request->user(), $files, 'archivos-'.$user->name, source: $user);

        return redirect()->route('exports.index')->with('ok', "Generando el ZIP con los archivos de {$user->name}.");
    }
}
