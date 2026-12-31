<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Vehicle;
use App\Services\Accounts;
use App\Services\TradeService;
use App\Support\Options;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Screens shared by purchases and sales. */
abstract class TradeController extends Controller
{
    /** @var class-string<Purchase|Sale> */
    protected string $model;

    protected array $meta;

    public function __construct(protected TradeService $trade) {}

    public function index(Request $request)
    {
        $query = $this->model::with('party')
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('party'), fn ($q, $v) => $q->where($this->meta['key'], $v))
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('doc_date', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('doc_date', '<=', $v))
            ->when($request->query('q'), fn ($q, $v) => $q->where('number', 'like', "%$v%"))
            ->when($request->query('payment'), function ($q, $v) {
                $q->where('status', 'completed')->whereColumn('paid_amount', '<', 'total');
                if ($v === 'overdue') {
                    $q->whereDate('due_date', '<', today());
                }
            });
        $totals = (clone $query)->where('status', 'completed')->selectRaw('sum(total) as total, sum(total - paid_amount) as due')->first();

        return view('admin.trade.index', [
            'meta' => $this->meta,
            'documents' => $query->orderByDesc('doc_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'parties' => $this->meta['party']::orderBy('name')->pluck('name', 'id'),
            'totals' => $totals,
        ]);
    }

    public function create()
    {
        return $this->form(null);
    }

    public function edit(string $id)
    {
        $document = $this->model::with('items')->findOrFail($id);
        abort_if($document->status === 'cancelled', 403, 'Cancelled documents cannot be edited.');

        return $this->form($document);
    }

    public function show(string $id)
    {
        return view('admin.trade.show', [
            'meta' => $this->meta,
            'document' => $this->model::with('items.fish', 'items.location', 'party', 'branch')->findOrFail($id),
        ]);
    }

    public function store(Request $request)
    {
        return $this->persist($request, null);
    }

    public function update(Request $request, string $id)
    {
        $document = $this->model::findOrFail($id);
        abort_if($document->status === 'cancelled', 403);

        return $this->persist($request, $document);
    }

    public function destroy(string $id)
    {
        $document = $this->model::where('status', '!=', 'cancelled')->findOrFail($id);
        $this->trade->cancel($document);

        return redirect()->route($this->meta['route'].'.show', $document->id)->with('success', $this->meta['singular'].' cancelled.');
    }

    private function form(?Model $document)
    {
        return view('admin.trade.form', [
            'meta' => $this->meta,
            'document' => $document,
            'parties' => $this->meta['party']::where(fn ($q) => $q->where('status', 1)->when($document, fn ($q) => $q->orWhere('id', $document->{$this->meta['key']})))->orderBy('name')->get(),
            'fish' => Options::fish(),
            'locations' => Options::storage(),
            'rates' => Options::latestRates(),
            'vehicles' => Vehicle::active()->pluck('number', 'id'),
        ]);
    }

    private function persist(Request $request, ?Model $document)
    {
        $isSale = $this->model === Sale::class;
        $owned = fn (string $table) => Rule::exists($table, 'id')->where('company_id', Tenant::id());
        $key = $this->meta['key'];

        $data = $request->validate([
            $key => ['required', $owned($this->meta['partyTable'])],
            'doc_date' => 'required|date|before_or_equal:today',
            'due_date' => 'nullable|date|after_or_equal:doc_date',
            'status' => 'required|in:order,completed',
            'discount' => 'nullable|numeric|min:0',
            'other_charges' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1|max:100',
            'items.*.fish_id' => ['required', $owned('fishs')],
            'items.*.storage_location_id' => ['nullable', $owned('storage_locations')],
            'items.*.weight_kg' => 'required|numeric|min:0.01|max:1000000',
            'items.*.rate' => 'required|numeric|min:0|max:1000000',
        ] + ($isSale ? [
            'vehicle_id' => ['nullable', $owned('vehicles')],
            'delivery_status' => 'nullable|in:pending,dispatched,delivered',
            'delivery_address' => 'nullable|string|max:500',
        ] : [
            'items.*.grade' => 'nullable|in:A,B,C',
        ]), [], ['items.*.fish_id' => 'fish', 'items.*.weight_kg' => 'weight', 'items.*.rate' => 'rate', $key => strtolower($this->meta['partyLabel'])]);

        $items = array_values($data['items']);
        unset($data['items']);

        // A completed bill has already moved stock and money, so it cannot fall back to being an order.
        if ($document?->status === 'completed') {
            $data['status'] = 'completed';
        }
        if ($isSale && $data['status'] === 'completed') {
            $this->checkCreditLimit($data, $items, $document);
        }

        $saved = $this->trade->save($this->model, $document, $data, $items);

        return redirect()->route($this->meta['route'].'.show', $saved->id)->with('success', $this->meta['singular'].' saved.');
    }

    private function checkCreditLimit(array $data, array $items, ?Model $document): void
    {
        $buyer = $this->meta['party']::find($data['buyer_id']);
        if ($buyer->credit_limit <= 0) {
            return;
        }
        $total = collect($items)->sum(fn ($i) => $i['weight_kg'] * $i['rate']) - ($data['discount'] ?? 0) + ($data['other_charges'] ?? 0);
        $balance = app(Accounts::class)->balance('buyer', $buyer->id);
        if ($document?->status === 'completed' && $document->buyer_id == $buyer->id) {
            $balance -= $document->total;
        }
        if ($balance + $total > $buyer->credit_limit) {
            throw ValidationException::withMessages(['buyer_id' => 'This sale would exceed the credit limit of '.money($buyer->credit_limit).' (outstanding '.money($balance).').']);
        }
    }
}
