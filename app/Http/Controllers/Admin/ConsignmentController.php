<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Departureproduct;
use App\Models\SellerUser;
use App\Models\Vehicle;
use App\Services\ConsignmentService;
use App\Support\Options;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ConsignmentController extends Controller
{
    public function __construct(private ConsignmentService $service) {}

    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = Departureproduct::with('seller', 'arrival')
            ->when($status === 'pending', fn ($q) => $q->whereIn('status', ['dispatched', 'arrived']))
            ->when($status && $status !== 'pending', fn ($q) => $q->where('status', $status))
            ->when($request->query('party'), fn ($q, $v) => $q->where('seller_id', $v))
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('departure_date', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('departure_date', '<=', $v))
            ->when($request->query('q'), fn ($q, $v) => $q->where(fn ($q) => $q->where('number', 'like', "%$v%")->orWhere('bag_name', 'like', "%$v%")));

        return view('admin.consignment.index', [
            'totals' => (clone $query)->selectRaw('sum(total_quantity) as bags, sum(total_weight) as weight, sum(net_amount) as net, sum(net_amount - paid_amount) as due')->first(),
            'consignments' => $query->orderByDesc('departure_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'parties' => SellerUser::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function show(string $id)
    {
        return view('admin.consignment.show', [
            'consignment' => Departureproduct::with('seller', 'arrival', 'vehicle', 'location', 'dispatchItems.departureFish', 'billItems.arrivalFish')->findOrFail($id),
        ]);
    }

    public function create()
    {
        return $this->form(null);
    }

    public function edit(string $id)
    {
        return $this->form(Departureproduct::with('arrival', 'dispatchItems', 'billItems')->findOrFail($id));
    }

    public function store(Request $request)
    {
        return $this->persist($request, null);
    }

    public function update(Request $request, string $id)
    {
        return $this->persist($request, Departureproduct::findOrFail($id));
    }

    public function destroy(string $id)
    {
        $this->service->delete(Departureproduct::findOrFail($id));

        return redirect()->route('admin.selling.index')->with('success', 'Consignment cancelled.');
    }

    /** Bills are only served to signed-in users of the owning company. */
    public function attachment(string $id, int $index)
    {
        $file = Departureproduct::findOrFail($id)->arrival?->files()[$index] ?? abort(404);
        $path = 'bill/attachment/'.basename($file);
        abort_unless(Storage::disk('local')->exists($path) || Storage::disk('public')->exists($path), 404);
        $disk = Storage::disk(Storage::disk('local')->exists($path) ? 'local' : 'public');

        // Older uploads were saved without an extension, so derive it from the content.
        $extension = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$disk->mimeType($path)] ?? 'bin';

        return response()->file($disk->path($path), ['Content-Disposition' => 'inline; filename="bill-'.$id.'-'.($index + 1).'.'.$extension.'"']);
    }

    private function form(?Departureproduct $consignment)
    {
        return view('admin.consignment.form', [
            'consignment' => $consignment,
            'sellers' => SellerUser::where(fn ($q) => $q->where('status', 1)->when($consignment, fn ($q) => $q->orWhere('id', $consignment->seller_id)))->orderBy('name')->get(),
            'fish' => Options::fish(),
            'locations' => Options::storage(),
            'vehicles' => Vehicle::active()->pluck('number', 'id'),
        ]);
    }

    private function persist(Request $request, ?Departureproduct $consignment)
    {
        $owned = fn (string $table) => Rule::exists($table, 'id')->where('company_id', Tenant::id());
        $line = 'required|numeric|min:0.01|max:100000';

        $input = $request->validate([
            'seller_id' => ['required', $owned('seller_users')],
            'departure_date' => 'required|date',
            'expected_arrival_date' => 'nullable|date|after_or_equal:departure_date',
            'bag_name' => 'required|string|max:255',
            'total_quantity' => 'required|integer|min:1|max:100000',
            'weight_per_bag' => 'required|numeric|min:0.01|max:100000',
            'booking_cost_per_bag' => 'required|numeric|min:0|max:100000',
            'vehicle_id' => ['nullable', $owned('vehicles')],
            'storage_location_id' => ['nullable', $owned('storage_locations')],
            'notes' => 'nullable|string|max:1000',
            'dispatch' => 'required|array|min:1|max:100',
            'dispatch.*.fish_id' => ['required', $owned('fishs')],
            'dispatch.*.quantity' => 'required|integer|min:1|max:100000',
            'dispatch.*.weight' => $line,
            'arrival_date' => 'nullable|date|after_or_equal:departure_date',
            'billing_date' => 'nullable|date|after_or_equal:departure_date|required_with:bill',
            'bill' => 'nullable|array|max:100',
            'bill.*.fish_id' => ['required', $owned('fishs')],
            'bill.*.quantity' => 'required|integer|min:1|max:100000',
            'bill.*.weight' => $line,
            'bill.*.price' => 'required|numeric|min:0|max:1000000',
            'commission_percent' => 'nullable|numeric|min:0|max:100',
            'other_deductions' => 'nullable|numeric|min:0',
            'attachment' => 'nullable|array|max:10',
            'attachment.*' => 'file|mimes:jpg,jpeg,png,pdf|max:4096',
        ], [], [
            'dispatch.*.fish_id' => 'fish', 'dispatch.*.quantity' => 'bags', 'dispatch.*.weight' => 'weight',
            'bill.*.fish_id' => 'fish', 'bill.*.quantity' => 'bags', 'bill.*.weight' => 'weight', 'bill.*.price' => 'price', 'seller_id' => 'market agent',
        ]);

        // Bills are private business documents, so they go on the non-public disk.
        $files = array_map(fn ($file) => basename($file->store('bill/attachment', 'local')), $request->file('attachment', []));

        $header = collect($input)->except(['dispatch', 'bill', 'attachment', 'arrival_date', 'billing_date'])->all();
        $saved = $this->service->save($consignment, $header, array_values($input['dispatch']), array_values($input['bill'] ?? []), [
            'arrival_date' => $input['arrival_date'] ?? null,
            'billing_date' => $input['billing_date'] ?? null,
            'files' => $files,
        ]);

        return redirect()->route('admin.selling.show', $saved->id)->with('success', 'Consignment saved.');
    }
}
