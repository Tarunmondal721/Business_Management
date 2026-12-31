<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Accounts;
use App\Services\Sequence;
use App\Support\Options;
use App\Support\PartyType;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function __construct(private Accounts $accounts) {}

    public function index(Request $request)
    {
        $payments = Payment::query()
            ->when($request->query('direction'), fn ($q, $v) => $q->where('direction', $v))
            ->when($request->query('party_type'), fn ($q, $v) => $q->where('party_type', $v))
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('paid_on', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('paid_on', '<=', $v))
            ->orderByDesc('paid_on')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.payment.index', compact('payments'));
    }

    public function create(Request $request)
    {
        $type = $request->query('party_type', 'buyer');
        $config = PartyType::get($type);
        $partyId = (int) $request->query('party_id');
        $balances = $this->accounts->balances($type);

        return view('admin.payment.form', [
            'type' => $type,
            'config' => $config,
            'partyId' => $partyId,
            'targetId' => (int) $request->query('target_id'),
            'parties' => $config['model']::orderBy('name')->pluck('name', 'id')
                ->map(fn ($name, $id) => $name.' — outstanding '.money($balances[$id] ?? 0)),
            'bills' => $partyId ? PartyType::documents($type)->where($config['key'], $partyId)
                ->whereColumn('paid_amount', '<', $config['amount'])->orderBy($config['date'])->get() : collect(),
        ]);
    }

    public function store(Request $request)
    {
        $type = $request->validate(['party_type' => 'required|in:buyer,supplier,seller'])['party_type'];
        $config = PartyType::get($type);
        $table = (new $config['model'])->getTable();

        $data = $request->validate([
            'party_type' => 'required',
            'party_id' => ['required', Rule::exists($table, 'id')->where('company_id', Tenant::id())],
            'direction' => 'required|in:in,out',
            'amount' => 'required|numeric|min:0.01|max:999999999',
            'paid_on' => 'required|date|before_or_equal:today',
            'method' => ['required', Rule::in(array_keys(Options::METHODS))],
            'reference' => 'nullable|string|max:255',
            'target_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($data['target_id'] ?? null) {
            $bill = PartyType::documents($type)->where($config['key'], $data['party_id'])->whereKey($data['target_id'])->first();
            if (! $bill) {
                throw ValidationException::withMessages(['target_id' => 'That bill does not belong to the selected party.']);
            }
        }

        $payment = DB::transaction(function () use ($data, $type) {
            $payment = Payment::create($data + [
                'number' => Sequence::next($data['direction'] === 'in' ? 'RC' : 'PV'),
                'created_by' => auth()->id(),
            ]);
            $this->accounts->reallocate($type, $payment->party_id);

            return $payment;
        });

        return redirect()->route('admin.payment.show', $payment->id)->with('success', 'Payment recorded.');
    }

    public function show(string $id)
    {
        $payment = Payment::findOrFail($id);

        return view('admin.payment.show', ['payment' => $payment, 'balance' => $this->accounts->balance($payment->party_type, $payment->party_id)]);
    }

    public function destroy(string $id)
    {
        $payment = Payment::findOrFail($id);
        DB::transaction(function () use ($payment) {
            $payment->delete();
            $this->accounts->reallocate($payment->party_type, $payment->party_id);
        });

        return redirect()->route('admin.payment.index')->with('success', "Payment {$payment->number} deleted and balances updated.");
    }

    public function statement(string $type, int $id)
    {
        $config = PartyType::get($type);
        abort_unless(auth()->user()->can($config['permission'].'.view'), 403);
        $party = $config['model']::findOrFail($id);

        $rows = PartyType::documents($type)->where($config['key'], $id)->get()->map(fn ($d) => [
            'date' => $d->{$config['date']}->toDateString(), 'ref' => $d->number, 'text' => $type === 'seller' ? \App\Support\Modules::agentSaleName().' bill' : ($type === 'buyer' ? 'Sale' : 'Purchase'),
            'bill' => (float) $d->{$config['amount']}, 'paid' => 0.0,
        ])->concat(Payment::withoutGlobalScope('branch')->where('party_type', $type)->where('party_id', $id)->get()->map(fn ($p) => [
            'date' => $p->paid_on->toDateString(), 'ref' => $p->number, 'text' => ($p->direction === 'in' ? 'Received' : 'Paid').' - '.(Options::METHODS[$p->method] ?? $p->method),
            'bill' => 0.0, 'paid' => (float) ($p->direction === $config['natural'] ? $p->amount : -$p->amount),
        ]))->sortBy('date')->values();

        return view('admin.payment.statement', compact('type', 'config', 'party', 'rows'));
    }
}
