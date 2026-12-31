<?php

namespace App\Http\Controllers\Admin;

use App\Models\Payment;
use App\Services\Accounts;
use App\Support\Field;
use App\Support\PartyType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Customers, suppliers and market agents: master data plus a running account. */
abstract class PartyController extends ResourceController
{
    protected string $partyType;

    private array $balances = [];

    protected function prepare($records): void
    {
        $this->balances = app(Accounts::class)->balances($this->partyType, $records->pluck('id')->all());
    }

    protected function openingField(): Field
    {
        return Field::make('opening_balance', 'Opening balance', 'number')->rules('nullable|numeric')->default(0)
            ->help($this->partyType === 'supplier' ? 'Amount you already owe them.' : 'Amount they already owe you.');
    }

    /** List-only column. */
    protected function balanceField(): Field
    {
        return Field::make('balance', 'Outstanding', 'computed')->listed(fn (Model $r) => money($this->balances[$r->id] ?? 0));
    }

    protected function persist(Model $record, array $data, Request $request): void
    {
        unset($data['balance']);
        parent::persist($record, $data, $request);
        app(Accounts::class)->reallocate($this->partyType, $record->id);
    }

    protected function blocker(Model $record): ?string
    {
        $config = PartyType::get($this->partyType);
        $query = $config['document']::withoutGlobalScope('branch')->where($config['key'], $record->id);
        if (method_exists($config['document'], 'bootSoftDeletes')) {
            $query->withTrashed();
        }
        $used = $query->exists() || Payment::withoutGlobalScope('branch')->where('party_type', $this->partyType)->where('party_id', $record->id)->exists();

        return $used ? "This {$this->singular} has transaction history. Mark them inactive instead." : null;
    }

    protected function rowActions(Model $record): array
    {
        return [['Statement', 'fa-file-lines', route('admin.party.statement', [$this->partyType, $record->id])]];
    }
}
