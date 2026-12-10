<?php

namespace App\Http\Controllers;

use App\Actions\AddMiner;
use App\Actions\DeleteMiner;
use App\Actions\UpdateMiner;
use App\Http\Requests\StoreMinerRequest;
use App\Http\Requests\UpdateMinerRequest;
use App\Http\Requests\UpdatePoolUrlRequest;
use App\Models\Miner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MinerController extends Controller
{
	private const HISTORY_ROWS = 20;

	public function index(Request $request): View
	{
		$recentChanges = fn ($query) => $query
			->select(['id', 'miner_id', 'old_pool_url', 'new_pool_url', 'old_worker_name', 'new_worker_name', 'ip_address', 'created_at'])
			->latest('id')
			->limit(self::HISTORY_ROWS);

		$miners = $request->user()->miners()
			->select(['id', 'public_id', 'user_id', 'name', 'ip_address', 'pool_url', 'worker_name'])
			->with(['poolUrlChanges' => $recentChanges])
			->withCount('poolUrlChanges')
			->orderBy('name')
			->get();

		return view('miners.index', ['miners' => $miners]);
	}

	public function store(StoreMinerRequest $request, AddMiner $addMiner): RedirectResponse
	{
		$user = $request->user();
		$attributes = $request->validated();
		$ipAddress = $request->ip();
		$miner = $addMiner->handle($user, $attributes, $ipAddress);
		$status = $miner->name.' added.';

		return redirect()->route('miners.index')->with('status', $status);
	}

	public function edit(Miner $miner): View
	{
		Gate::authorize('update', $miner);

		return view('miners.edit', ['miner' => $miner]);
	}

	public function update(UpdateMinerRequest $request, Miner $miner, UpdateMiner $updateMiner): RedirectResponse
	{
		$user = $request->user();
		$attributes = $request->validated();
		$ipAddress = $request->ip();
		$updateMiner->handle($miner, $user, $attributes, $ipAddress);

		return redirect()->route('miners.index')->with('status', 'Miner updated.');
	}

	public function confirmDelete(Miner $miner): View
	{
		Gate::authorize('delete', $miner);

		return view('miners.delete', ['miner' => $miner]);
	}

	public function destroy(Request $request, Miner $miner, DeleteMiner $deleteMiner): RedirectResponse
	{
		Gate::authorize('delete', $miner);
		$user = $request->user();
		$ipAddress = $request->ip();
		$deleteMiner->handle($miner, $user, $ipAddress);

		return redirect()->route('miners.index')->with('status', 'Miner deleted.');
	}

	public function updatePoolUrl(UpdatePoolUrlRequest $request, Miner $miner, UpdateMiner $updateMiner): RedirectResponse
	{
		$user = $request->user();
		$attributes = $request->validated();
		$ipAddress = $request->ip();

		$changed = $updateMiner->handle($miner, $user, $attributes, $ipAddress);
		$outcome = $changed ? 'updated' : 'unchanged';
		$status = 'Pool URL '.$outcome.' for '.$miner->name.'.';

		return redirect()->route('miners.index')->with('status', $status);
	}
}
