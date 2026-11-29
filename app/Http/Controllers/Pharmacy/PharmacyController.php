<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\PharmacyBatch;
use App\Models\PharmacyMedicine;
use App\Models\PrescriptionDispensation;
use App\Models\Supplier;
use App\Models\VisitPrescription;
use App\Services\PharmacyInventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class PharmacyController extends Controller
{
    public function __construct(
        private readonly PharmacyInventoryService $inventoryService,
    ) {}

    public function dashboard(): View
    {
        $today = now()->toDateString();
        $next31DaysExclusive = now()->addDays(31)->toDateString();

        $medicines = PharmacyMedicine::query()
            ->with(['batches'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $lowStockMedicines = $medicines->filter(fn (PharmacyMedicine $m): bool => $m->isLowStock())->values();

        $expiringBatches = PharmacyBatch::query()
            ->with('medicine:id,name')
            ->where('quantity_available', '>', 0)
            ->where('expiry_date', '>=', $today)
            ->where('expiry_date', '<', $next31DaysExclusive)
            ->orderBy('expiry_date')
            ->get();

        $pendingPrescriptions = VisitPrescription::query()
            ->with(['visit:id,visit_number,patient_name'])
            ->whereColumn('dispensed_quantity', '<', 'quantity')
            ->latest('id')
            ->limit(25)
            ->get();

        $recentDispensations = PrescriptionDispensation::query()
            ->with(['medicine:id,name', 'batch:id,batch_number', 'dispensedBy:id,name'])
            ->latest('dispensed_at')
            ->limit(15)
            ->get();

        $stats = [
            'total_medicines' => $medicines->count(),
            'low_stock_count' => $lowStockMedicines->count(),
            'expiring_soon_count' => $expiringBatches->count(),
            'pending_prescriptions' => $pendingPrescriptions->count(),
        ];

        return view('pharmacy.dashboard', compact(
            'medicines',
            'lowStockMedicines',
            'expiringBatches',
            'pendingPrescriptions',
            'recentDispensations',
            'stats'
        ));
    }

    public function inventory(Request $request): View
    {
        $query = PharmacyMedicine::query()->with(['batches', 'supplier:id,name,is_active']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('generic_name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($category = trim((string) $request->input('category'))) {
            $query->where('category', $category);
        }

        $medicines = $query->orderBy('name')->paginate(15)->withQueryString();
        $assignedSupplierIds = $medicines->pluck('supplier_id')->filter()->unique()->all();

        $suppliers = Supplier::query()
            ->where(function ($supplierQuery) use ($assignedSupplierIds): void {
                $supplierQuery->where('is_active', true);
                if ($assignedSupplierIds !== []) {
                    $supplierQuery->orWhereIn('id', $assignedSupplierIds);
                }
            })
            ->orderBy('name')
            ->get();

        return view('pharmacy.inventory', compact('medicines', 'suppliers'));
    }

    public function storeMedicine(Request $request): RedirectResponse
    {
        $request->merge([
            'sku' => strtoupper(trim((string) $request->input('sku'))),
        ]);

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:40', 'unique:pharmacy_medicines,sku'],
            'name' => ['required', 'string', 'max:160'],
            'brand' => ['nullable', 'string', 'max:120'],
            'generic_name' => ['nullable', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:60'],
            'strength' => ['nullable', 'string', 'max:60'],
            'default_dosage' => ['nullable', 'string', 'max:60'],
            'default_timing' => ['nullable', 'string', 'max:60'],
            'default_duration' => ['nullable', 'string', 'max:60'],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:10000'],
            'requires_prescription' => ['nullable', 'boolean'],
            'initial_batch_number' => ['nullable', 'required_with:initial_quantity,initial_expiry_date', 'string', 'max:60'],
            'initial_quantity' => ['nullable', 'required_with:initial_batch_number,initial_expiry_date', 'integer', 'min:1', 'max:100000'],
            'initial_expiry_date' => ['nullable', 'required_with:initial_batch_number,initial_quantity', 'date', 'after_or_equal:today'],
        ]);

        $medicine = PharmacyMedicine::query()->create([
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'brand' => $validated['brand'] ?? null,
            'generic_name' => $validated['generic_name'] ?? null,
            'category' => $validated['category'],
            'strength' => $validated['strength'] ?? null,
            'default_dosage' => $validated['default_dosage'] ?? null,
            'default_timing' => $validated['default_timing'] ?? null,
            'default_duration' => $validated['default_duration'] ?? null,
            'manufacturer' => $validated['manufacturer'] ?? null,
            'supplier_id' => $validated['supplier_id'] ?? null,
            'purchase_price' => (float) ($validated['purchase_price'] ?? 0),
            'unit_price' => $validated['unit_price'],
            'reorder_level' => $validated['reorder_level'],
            'requires_prescription' => $request->boolean('requires_prescription'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        if (! empty($validated['initial_batch_number']) && ! empty($validated['initial_quantity']) && ! empty($validated['initial_expiry_date'])) {
            $supplierName = $medicine->supplier?->name;
            $this->inventoryService->addBatch($medicine, [
                'supplier_id' => $medicine->supplier_id,
                'supplier_name' => $supplierName,
                'batch_number' => $validated['initial_batch_number'],
                'quantity_received' => $validated['initial_quantity'],
                'expiry_date' => $validated['initial_expiry_date'],
                'cost_price' => (float) ($validated['purchase_price'] ?? 0),
                'unit_price' => $medicine->unit_price,
            ], $request->user());
        }

        return redirect()
            ->route('pharmacy.inventory')
            ->with('success', "Medicine {$medicine->name} added to pharmacy inventory.");
    }

    public function updateMedicine(Request $request, PharmacyMedicine $medicine): RedirectResponse
    {
        $request->merge([
            'sku' => strtoupper(trim((string) $request->input('sku'))),
        ]);

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:40', Rule::unique('pharmacy_medicines', 'sku')->ignore($medicine->id)],
            'name' => ['required', 'string', 'max:160'],
            'brand' => ['nullable', 'string', 'max:120'],
            'generic_name' => ['nullable', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:60'],
            'strength' => ['nullable', 'string', 'max:60'],
            'default_dosage' => ['nullable', 'string', 'max:60'],
            'default_timing' => ['nullable', 'string', 'max:60'],
            'default_duration' => ['nullable', 'string', 'max:60'],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:10000'],
        ]);

        $medicine->update([
            'sku' => $validated['sku'],
            'name' => $validated['name'],
            'brand' => array_key_exists('brand', $validated) ? $validated['brand'] : $medicine->brand,
            'generic_name' => array_key_exists('generic_name', $validated) ? $validated['generic_name'] : $medicine->generic_name,
            'category' => $validated['category'],
            'strength' => array_key_exists('strength', $validated) ? $validated['strength'] : $medicine->strength,
            'default_dosage' => array_key_exists('default_dosage', $validated) ? $validated['default_dosage'] : $medicine->default_dosage,
            'default_timing' => array_key_exists('default_timing', $validated) ? $validated['default_timing'] : $medicine->default_timing,
            'default_duration' => array_key_exists('default_duration', $validated) ? $validated['default_duration'] : $medicine->default_duration,
            'manufacturer' => array_key_exists('manufacturer', $validated) ? $validated['manufacturer'] : $medicine->manufacturer,
            'supplier_id' => array_key_exists('supplier_id', $validated) ? $validated['supplier_id'] : $medicine->supplier_id,
            'purchase_price' => (float) ($validated['purchase_price'] ?? $medicine->purchase_price),
            'unit_price' => $validated['unit_price'],
            'reorder_level' => $validated['reorder_level'],
            'requires_prescription' => $request->has('requires_prescription')
                ? $request->boolean('requires_prescription')
                : $medicine->requires_prescription,
            'is_active' => $request->has('is_active')
                ? $request->boolean('is_active')
                : $medicine->is_active,
        ]);

        return back()->with('success', "Medicine {$medicine->name} updated successfully.");
    }

    public function destroyMedicine(PharmacyMedicine $medicine): RedirectResponse
    {
        if ($medicine->dispensations()->exists()) {
            return back()->with('error', "Cannot delete {$medicine->name} because dispensing history exists. Deactivate it instead to preserve clinical records.");
        }

        $name = $medicine->name;
        $medicine->delete();

        return back()->with('success', "Medicine {$name} deleted from inventory.");
    }

    public function storeBatch(Request $request, PharmacyMedicine $medicine): RedirectResponse
    {
        $request->merge([
            'batch_number' => strtoupper(trim((string) $request->input('batch_number'))),
        ]);

        $validated = $request->validate([
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'batch_number' => [
                'required',
                'string',
                'max:60',
                Rule::unique('pharmacy_batches', 'batch_number')->where('pharmacy_medicine_id', $medicine->id),
            ],
            'supplier_name' => ['nullable', 'string', 'max:120'],
            'expiry_date' => ['required', 'date', 'after_or_equal:today'],
            'quantity_received' => ['required', 'integer', 'min:1', 'max:100000'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (! empty($validated['supplier_id']) && empty($validated['supplier_name'])) {
            $validated['supplier_name'] = Supplier::query()->find($validated['supplier_id'])?->name;
        }

        if (! array_key_exists('cost_price', $validated) || $validated['cost_price'] === null) {
            $validated['cost_price'] = (float) $medicine->purchase_price;
        }

        $batch = $this->inventoryService->addBatch($medicine, $validated, $request->user());

        return back()->with('success', "Restocked batch {$batch->batch_number} ({$batch->quantity_received} units) for {$medicine->name}.");
    }

    public function destroyBatch(PharmacyBatch $batch): RedirectResponse
    {
        $number = $batch->batch_number;
        $batch->delete();

        return back()->with('success', "Batch {$number} removed.");
    }

    public function dispensePrescription(Request $request, VisitPrescription $visitPrescription): RedirectResponse
    {
        $remaining = max(1, $visitPrescription->quantity - $visitPrescription->dispensed_quantity);

        $validated = $request->validate([
            'pharmacy_medicine_id' => ['required', 'integer', 'exists:pharmacy_medicines,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$remaining],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $medicine = PharmacyMedicine::query()->findOrFail($validated['pharmacy_medicine_id']);

        try {
            $this->inventoryService->dispense(
                medicine: $medicine,
                quantity: (int) $validated['quantity'],
                actor: $request->user(),
                visitPrescription: $visitPrescription->loadMissing('visit.patient'),
                patient: $visitPrescription->visit?->patient,
                notes: $validated['notes'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Dispensed {$validated['quantity']} x {$medicine->name} using FEFO stock rotation.");
    }
}
