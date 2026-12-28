<?php

namespace App\Services;

use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A group is a name that monitors share. Monitors don't need one.
 * A workspace also keeps a list of names to offer while no monitor uses them.
 */
class GroupService
{
    /**
     * Every group to choose from: those in use first, then the ones on offer.
     *
     * @return list<string>
     */
    public function names(Workspace $workspace): array
    {
        return $workspace->monitors()->whereNotNull('group_name')->orderBy('name')->pluck('group_name')
            ->concat($workspace->offeredGroups())
            ->unique()
            ->values()
            ->all();
    }

    public function rename(Workspace $workspace, string $group, string $name): void
    {
        DB::transaction(function () use ($workspace, $group, $name): void {
            $this->lock($workspace);
            $others = array_diff($this->existing($workspace, $group), [$group]);

            foreach ($others as $other) {
                if (Str::lower($other) === Str::lower($name)) {
                    throw ValidationException::withMessages(['name' => "There is already a group called {$other}. Merge the two instead, or choose another name."]);
                }
            }

            $this->moveMonitors($workspace, $group, $name);
            $this->offer($workspace, array_map(fn (string $offered): string => $offered === $group ? $name : $offered, $workspace->offeredGroups()));
        });
    }

    /**
     * Remove a group. Its monitors go to another one, or to none at all.
     * Merging two groups is the same thing.
     */
    public function remove(Workspace $workspace, string $group, ?string $moveTo): void
    {
        DB::transaction(function () use ($workspace, $group, $moveTo): void {
            $this->lock($workspace);
            $others = array_diff($this->existing($workspace, $group), [$group]);

            if ($moveTo !== null && ! in_array($moveTo, $others, true)) {
                throw ValidationException::withMessages(['move_to' => 'Choose one of your other groups.']);
            }

            $this->moveMonitors($workspace, $group, $moveTo);
            $this->offer($workspace, array_values(array_diff($workspace->offeredGroups(), [$group])));
        });
    }

    /**
     * One change at a time, so that none is lost.
     */
    private function lock(Workspace $workspace): void
    {
        Workspace::query()->whereKey($workspace->id)->lockForUpdate()->first();
        $workspace->refresh();
    }

    /**
     * @return list<string> every group, as long as the given one is among them
     */
    private function existing(Workspace $workspace, string $group): array
    {
        $names = $this->names($workspace);

        if (! in_array($group, $names, true)) {
            throw ValidationException::withMessages(['group' => 'That group no longer exists. Reload the page.']);
        }

        return $names;
    }

    /**
     * Compared in PHP, because MySQL sees no difference between "API" and "api".
     */
    private function moveMonitors(Workspace $workspace, string $from, ?string $to): void
    {
        $ids = $workspace->monitors()->pluck('group_name', 'id')->filter(fn (?string $name): bool => $name === $from)->keys();

        $workspace->monitors()->whereKey($ids)->update(['group_name' => $to]);
    }

    /**
     * @param  list<string>  $names
     */
    private function offer(Workspace $workspace, array $names): void
    {
        $workspace->forceFill(['group_names' => $names])->save();
    }
}
