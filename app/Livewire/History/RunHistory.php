<?php

namespace App\Livewire\History;

use App\Enums\Provider;
use App\Enums\RunStatus;
use App\Models\Run;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
#[Title('Run History')]
class RunHistory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $provider = '';

    public string $model = '';

    public string $status = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public string $minCost = '';

    public string $maxCost = '';

    public function updated(string $property): void
    {
        if ($property !== 'page') {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'provider', 'model', 'status', 'dateFrom', 'dateTo', 'minCost', 'maxCost']);
        $this->resetPage();
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $runs = Run::query()
            ->where('user_id', $user->id)
            ->when(trim($this->search) !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('prompt', 'like', $term)->orWhere('response', 'like', $term));
            })
            ->when($this->provider !== '', fn ($q) => $q->where('provider', $this->provider))
            ->when(trim($this->model) !== '', fn ($q) => $q->where('model', 'like', '%'.trim($this->model).'%'))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->when($this->minCost !== '' && is_numeric($this->minCost), fn ($q) => $q->where('cost_usd', '>=', (float) $this->minCost))
            ->when($this->maxCost !== '' && is_numeric($this->maxCost), fn ($q) => $q->where('cost_usd', '<=', (float) $this->maxCost))
            ->latest('id')
            ->paginate(15);

        return view('livewire.history.run-history', [
            'runs' => $runs,
            'providers' => Provider::cases(),
            'statuses' => RunStatus::cases(),
        ]);
    }
}
