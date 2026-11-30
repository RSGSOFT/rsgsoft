<?php

namespace App\Livewire\Admin\Leads;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\AdminSearch;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Lead list, newest first. Leads are never created or deleted here; each row opens the lead screen.
 */
#[Layout('components.layouts.admin')]
class LeadIndex extends Component
{
    use AuthorizesAdmin, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $product = '';

    #[Url(except: '')]
    public string $vendor = '';

    /**
     * Y-m-d, inclusive, in the app timezone.
     */
    #[Url(as: 'from', except: '')]
    public string $dateFrom = '';

    /**
     * Y-m-d, inclusive, in the app timezone.
     */
    #[Url(as: 'to', except: '')]
    public string $dateTo = '';

    #[Url(as: 'per_page', except: 25)]
    public int $perPage = 25;

    #[Locked]
    public ?string $flash = null;

    public function mount(): void
    {
        $status = session('admin.status');
        $this->flash = is_string($status) ? $status : null;
    }

    /**
     * Any filter, search or per-page change starts again from page 1.
     */
    public function updated(string $property): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'type', 'product', 'vendor', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    public function paginationView(): string
    {
        return 'livewire.admin.partials.pagination';
    }

    /**
     * @return list<int>
     */
    public function perPageOptions(): array
    {
        return [10, 25, 50, 100];
    }

    public function render(): View
    {
        return view('livewire.admin.leads.index', [
            'leads' => $this->query()->paginate($this->perPageValue()),
            // Leads keep their product after it is soft-deleted, so deleted products stay filterable.
            'products' => Product::withTrashed()->orderBy('name')->get(['id', 'name', 'deleted_at']),
            'vendors' => Vendor::query()->orderBy('name')->get(['id', 'name']),
            'perPageOptions' => $this->perPageOptions(),
            'hasFilters' => $this->search !== '' || $this->status !== '' || $this->type !== '' || $this->product !== ''
                || $this->vendor !== '' || $this->dateFrom !== '' || $this->dateTo !== '',
        ])->title(__('admin.leads.title'));
    }

    /**
     * @return Builder<Lead>
     */
    protected function query(): Builder
    {
        $query = Lead::query()->with([
            'product' => fn ($product) => $product->select(['id', 'name', 'deleted_at']),
            'vendor:id,name',
        ]);

        AdminSearch::apply($query, $this->search, ['name', 'phone', 'email', 'company']);

        if (LeadStatus::tryFrom($this->status) !== null) {
            $query->where('status', $this->status);
        }

        if (LeadType::tryFrom($this->type) !== null) {
            $query->where('type', $this->type);
        }

        if (ctype_digit($this->product)) {
            $query->where('product_id', (int) $this->product);
        }

        if (ctype_digit($this->vendor)) {
            $query->where('vendor_id', (int) $this->vendor);
        }

        $from = $this->parseDate($this->dateFrom);
        $to = $this->parseDate($this->dateTo);

        if ($from !== null) {
            $query->where('created_at', '>=', $from->startOfDay());
        }

        if ($to !== null) {
            $query->where('created_at', '<', $to->addDay()->startOfDay());
        }

        return $query->latestFirst();
    }

    protected function perPageValue(): int
    {
        return in_array($this->perPage, $this->perPageOptions(), true) ? $this->perPage : 25;
    }

    /**
     * A Y-m-d date in the app timezone, or null when the value is empty or not a real date.
     */
    protected function parseDate(string $value): ?Carbon
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('!Y-m-d', $value, config('app.timezone'));
        } catch (InvalidFormatException) {
            return null;
        }

        // Overflowing dates such as 2026-02-31 are rejected rather than moved to the next month.
        return $date instanceof Carbon && $date->format('Y-m-d') === $value ? $date : null;
    }
}
